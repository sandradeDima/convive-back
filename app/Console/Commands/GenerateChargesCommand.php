<?php

namespace App\Console\Commands;

use App\Models\Charge;
use App\Models\Unit;
use App\Models\UnitChargeOverride;
use App\Models\UnitExpense;
use App\Services\PushNotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GenerateChargesCommand extends Command
{
    protected $signature = 'charges:generate {--force : Generate even if not the scheduled day}';
    protected $description = 'Generate unit expenses from active charges';

    public function handle(): int
    {
        $today = Carbon::today();
        $currentDay = $today->day;
        $currentPeriod = $today->format('Y-m');

        $this->info("🔍 Checking charges for {$today->format('Y-m-d')} (day {$currentDay})...");

        $charges = Charge::where('is_active', true)->get();
        $totalGenerated = 0;

        foreach ($charges as $charge) {
            $generated = $this->processCharge($charge, $today, $currentDay, $currentPeriod);
            $totalGenerated += $generated;
        }

        $this->info("✅ Done. Generated {$totalGenerated} expense records.");

        return self::SUCCESS;
    }

    private function processCharge(Charge $charge, Carbon $today, int $currentDay, string $currentPeriod): int
    {
        if ($charge->type === 'unico') {
            return $this->processOneTimeCharge($charge, $today);
        }

        return $this->processRecurringCharge($charge, $today, $currentDay, $currentPeriod);
    }

    private function processOneTimeCharge(Charge $charge, Carbon $today): int
    {
        if (!$charge->charge_date) return 0;

        $chargeDate = Carbon::parse($charge->charge_date);

        // Only generate on the exact date
        if (!$today->isSameDay($chargeDate) && !$this->option('force')) {
            return 0;
        }

        $period = $chargeDate->format('Y-m');
        $generated = $this->generateForAllUnits($charge, $period, $chargeDate);

        // Deactivate after generation
        if ($generated > 0) {
            $charge->update(['is_active' => false]);
            $this->line("  → One-time charge '{$charge->name}' deactivated after generation.");
        }

        return $generated;
    }

    private function processRecurringCharge(Charge $charge, Carbon $today, int $currentDay, string $currentPeriod): int
    {
        // Check if today is the day_of_month for this charge
        if ($currentDay !== $charge->day_of_month && !$this->option('force')) {
            return 0;
        }

        // Check frequency: should we generate this period?
        if (!$this->shouldGenerateThisPeriod($charge, $today)) {
            return 0;
        }

        $dueDate = $today->copy()->endOfMonth();

        return $this->generateForAllUnits($charge, $currentPeriod, $dueDate);
    }

    private function shouldGenerateThisPeriod(Charge $charge, Carbon $today): bool
    {
        $month = $today->month;

        return match ($charge->frequency) {
            'mensual' => true,
            'bimestral' => $month % 2 === 1,     // Jan, Mar, May...
            'trimestral' => in_array($month, [1, 4, 7, 10]),
            'semestral' => in_array($month, [1, 7]),
            'anual' => $month === 1,
            default => true,
        };
    }

    private function generateForAllUnits(Charge $charge, string $period, Carbon $dueDate): int
    {
        // Get all units for this condominium
        $units = Unit::where('condominium_id', $charge->condominium_id)->get();

        // Get overrides indexed by unit_id
        $overrides = UnitChargeOverride::where('charge_id', $charge->id)
            ->where('is_active', true)
            ->get()
            ->keyBy('unit_id');

        $generated = 0;
        $monthName = $this->getSpanishMonth($dueDate->month);
        $year = $dueDate->year;

        foreach ($units as $unit) {
            // Check if already exists (prevent duplicates)
            $exists = UnitExpense::where('charge_id', $charge->id)
                ->where('unit_id', $unit->id)
                ->where('period', $period)
                ->exists();

            if ($exists) continue;

            // Determine amount (override or general)
            $override = $overrides->get($unit->id);
            $amount = $override ? $override->amount : $charge->amount;

            $concept = "{$charge->name} - {$monthName} {$year}";

            UnitExpense::create([
                'condominium_id' => $charge->condominium_id,
                'unit_id' => $unit->id,
                'charge_id' => $charge->id,
                'period' => $period,
                'concept' => $concept,
                'amount' => $amount,
                'due_date' => $dueDate,
                'status' => 'pendiente',
            ]);

            // Send push notification to unit residents
            try {
                $pushService = new PushNotificationService();
                $pushService->sendToUnit(
                    $unit->id,
                    'Nuevo cobro generado',
                    "{$concept} - \${$amount}",
                    ['type' => 'expense'],
                    $charge->condominium_id
                );
            } catch (\Exception $e) {
                // Don't fail charge generation if push fails
            }

            $generated++;
        }

        if ($generated > 0) {
            $this->line("  ✓ '{$charge->name}': {$generated} expenses generated for period {$period}");
        }

        return $generated;
    }

    private function getSpanishMonth(int $month): string
    {
        return [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
        ][$month];
    }
}
