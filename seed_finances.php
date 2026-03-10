<?php

use App\Models\Condominium;
use App\Models\Unit;
use App\Models\Transaction;
use App\Models\PaymentReceipt;
use App\Models\UnitExpense;

$condo = Condominium::first();

echo "Limpiando datos...\n";
Transaction::where('condominium_id', $condo->id)->delete();
PaymentReceipt::where('condominium_id', $condo->id)->delete();
UnitExpense::where('condominium_id', $condo->id)->delete();
echo "  ✅ Todo limpio\n\n";

$units = Unit::where('condominium_id', $condo->id)->get();

echo "Creando 2 expensas pendientes por unidad...\n";
foreach ($units as $unit) {
    // Expensas Febrero 2026 (vencida - morosa)
    UnitExpense::create([
        'condominium_id' => $condo->id,
        'unit_id' => $unit->id,
        'concept' => 'Expensas Febrero 2026',
        'amount' => 150.00,
        'due_date' => '2026-02-28',
        'status' => 'pendiente',
    ]);

    // Expensas Marzo 2026 (próxima a vencer)
    UnitExpense::create([
        'condominium_id' => $condo->id,
        'unit_id' => $unit->id,
        'concept' => 'Expensas Marzo 2026',
        'amount' => 150.00,
        'due_date' => '2026-03-31',
        'status' => 'pendiente',
    ]);

    echo "  {$unit->name}: Expensas Feb (vencida) + Mar (pendiente) = \$300\n";
}

echo "\n✅ Listo!\n";
echo "Unidades: {$units->count()}\n";
echo "Expensas creadas: " . UnitExpense::where('condominium_id', $condo->id)->count() . "\n";
echo "  - Vencidas: " . UnitExpense::where('condominium_id', $condo->id)->where('due_date', '<', now())->count() . "\n";
echo "  - Por vencer: " . UnitExpense::where('condominium_id', $condo->id)->where('due_date', '>=', now())->count() . "\n";
echo "Comprobantes: " . PaymentReceipt::where('condominium_id', $condo->id)->count() . "\n";
echo "Transacciones: " . Transaction::where('condominium_id', $condo->id)->count() . "\n";
