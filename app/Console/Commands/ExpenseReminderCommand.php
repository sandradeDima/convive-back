<?php

namespace App\Console\Commands;

use App\Models\UnitExpense;
use App\Services\PushNotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ExpenseReminderCommand extends Command
{
    protected $signature = 'expenses:remind';
    protected $description = 'Send push reminders for upcoming and overdue expenses';

    public function handle(): int
    {
        $pushService = new PushNotificationService();
        $today = Carbon::today();

        // 1. Expenses due in 3 days
        $upcomingDate = $today->copy()->addDays(3)->toDateString();
        $upcoming = UnitExpense::where('status', 'pendiente')
            ->whereDate('due_date', $upcomingDate)
            ->get();

        foreach ($upcoming as $expense) {
            try {
                $pushService->sendToUnit(
                    $expense->unit_id,
                    '⏰ Cobro próximo a vencer',
                    "{$expense->concept} vence el {$expense->due_date->format('d/m/Y')} - \${$expense->amount}",
                    ['type' => 'expense'],
                    $expense->condominium_id
                );
            } catch (\Exception $e) {
                Log::error('Push notification failed: ' . $e->getMessage());
            }
        }

        $this->info("⏰ Sent {$upcoming->count()} upcoming reminders (3 days).");

        // 2. Overdue expenses (just became overdue today)
        $yesterday = $today->copy()->subDay()->toDateString();
        $overdue = UnitExpense::where('status', 'pendiente')
            ->whereDate('due_date', $yesterday)
            ->get();

        foreach ($overdue as $expense) {
            try {
                $pushService->sendToUnit(
                    $expense->unit_id,
                    '🔴 Cobro vencido',
                    "{$expense->concept} venció ayer - \${$expense->amount}",
                    ['type' => 'expense'],
                    $expense->condominium_id
                );
            } catch (\Exception $e) {
            }
        }

        $this->info("🔴 Sent {$overdue->count()} overdue reminders.");

        return self::SUCCESS;
    }
}
