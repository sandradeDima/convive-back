<?php

/**
 * Seed expenses for resident testing.
 *
 * Usage: php artisan tinker seed_expenses.php
 */

use App\Models\UnitExpense;
use App\Models\Unit;
use App\Models\Condominium;

$condo = Condominium::first();
if (!$condo) {
    echo "No condominium found.\n";
    return;
}

$units = Unit::where('condominium_id', $condo->id)->get();
if ($units->isEmpty()) {
    echo "No units found.\n";
    return;
}

// Clear existing
UnitExpense::where('condominium_id', $condo->id)->delete();
echo "Cleared existing expenses.\n";

$months = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
           'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

foreach ($units as $unit) {
    $currentMonth = now()->month;
    $currentYear = now()->year;

    // Current month — pending (not yet due)
    UnitExpense::create([
        'condominium_id' => $condo->id,
        'unit_id' => $unit->id,
        'concept' => "Expensa {$months[$currentMonth-1]} {$currentYear}",
        'amount' => 150.00,
        'due_date' => "{$currentYear}-" . str_pad($currentMonth, 2, '0', STR_PAD_LEFT) . "-15",
        'status' => 'pendiente',
    ]);

    // Previous month — pending (overdue, simulates late payment)
    $prevDate = now()->subMonth();
    UnitExpense::create([
        'condominium_id' => $condo->id,
        'unit_id' => $unit->id,
        'concept' => "Expensa {$months[$prevDate->month-1]} {$prevDate->year}",
        'amount' => 150.00,
        'due_date' => "{$prevDate->year}-" . str_pad($prevDate->month, 2, '0', STR_PAD_LEFT) . "-15",
        'status' => 'pendiente',
    ]);

    // Extra charge — current month
    UnitExpense::create([
        'condominium_id' => $condo->id,
        'unit_id' => $unit->id,
        'concept' => 'Cuota Extraordinaria - Mantenimiento',
        'amount' => 75.00,
        'due_date' => now()->day(20)->toDateString(),
        'status' => 'pendiente',
    ]);

    // Paid expenses (2-4 months ago)
    for ($i = 2; $i <= 4; $i++) {
        $date = now()->subMonths($i);
        $m = $date->month;
        $y = $date->year;

        UnitExpense::create([
            'condominium_id' => $condo->id,
            'unit_id' => $unit->id,
            'concept' => "Expensa {$months[$m-1]} {$y}",
            'amount' => 150.00,
            'due_date' => "{$y}-" . str_pad($m, 2, '0', STR_PAD_LEFT) . "-15",
            'status' => 'pagado',
            'paid_at' => $date->copy()->day(12)->toDateTimeString(),
        ]);
    }
}

$total = UnitExpense::where('condominium_id', $condo->id)->count();
$pending = UnitExpense::where('condominium_id', $condo->id)->where('status', 'pendiente')->count();
$paid = UnitExpense::where('condominium_id', $condo->id)->where('status', 'pagado')->count();

echo "Done! Created {$total} expenses ({$pending} pending, {$paid} paid) for {$units->count()} units.\n";
