<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\Traits\ResolvesCondominium;
use App\Models\Charge;
use App\Models\PaymentReceipt;
use App\Models\Unit;
use App\Models\UnitChargeOverride;
use App\Models\UnitExpense;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ChargeController extends Controller
{
    use ResolvesCondominium;

    public function index(Request $request)
    {
        $condoId = $this->getCondominiumId($request);
        if (!$condoId) {
            return response()->json(['message' => 'No condominium assigned'], 403);
        }

        $charges = Charge::where('condominium_id', $condoId)
            ->where('is_active', true)
            ->withCount('overrides')
            ->orderBy('is_active', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json(['data' => $charges]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'type' => 'required|in:recurrente,unico',
            'frequency' => 'required_if:type,recurrente|in:mensual,bimestral,trimestral,semestral,anual',
            'day_of_month' => 'required_if:type,recurrente|integer|min:1|max:28',
            'charge_date' => 'required_if:type,unico|date',
        ]);

        $condoId = $this->getCondominiumId($request);
        if (!$condoId) {
            return response()->json(['message' => 'No condominium assigned'], 403);
        }

        $charge = Charge::create([
            'condominium_id' => $condoId,
            'name' => $request->name,
            'amount' => $request->amount,
            'type' => $request->type,
            'frequency' => $request->type === 'recurrente' ? $request->frequency : 'mensual',
            'day_of_month' => $request->type === 'recurrente' ? $request->day_of_month : 1,
            'charge_date' => $request->type === 'unico' ? $request->charge_date : null,
            'is_active' => true,
        ]);

        // Immediately generate expenses if today matches the charge day
        $generated = $this->generateImmediately($charge);

        return response()->json([
            'message' => $generated > 0
                ? "Cobro creado y {$generated} expensas generadas"
                : 'Cobro creado correctamente',
            'data' => $charge,
            'expenses_generated' => $generated,
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $condoId = $this->getCondominiumId($request);
        $charge = Charge::where('id', $id)->where('condominium_id', $condoId)->firstOrFail();

        $request->validate([
            'name' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'type' => 'required|in:recurrente,unico',
            'frequency' => 'required_if:type,recurrente|in:mensual,bimestral,trimestral,semestral,anual',
            'day_of_month' => 'required_if:type,recurrente|integer|min:1|max:28',
            'charge_date' => 'required_if:type,unico|date',
        ]);

        $charge->update([
            'name' => $request->name,
            'amount' => $request->amount,
            'type' => $request->type,
            'frequency' => $request->type === 'recurrente' ? $request->frequency : $charge->frequency,
            'day_of_month' => $request->type === 'recurrente' ? $request->day_of_month : $charge->day_of_month,
            'charge_date' => $request->type === 'unico' ? $request->charge_date : null,
        ]);

        return response()->json([
            'message' => 'Cobro actualizado correctamente',
            'data' => $charge,
        ]);
    }

    public function toggle(Request $request, $id)
    {
        $condoId = $this->getCondominiumId($request);
        $charge = Charge::where('id', $id)->where('condominium_id', $condoId)->firstOrFail();

        $updated = $charge->update(['is_active' => !$charge->is_active]);

        return response()->json([
            'message' => $charge->is_active ? 'Cobro activado' : 'Cobro desactivado',
            'data' => $charge,
            'actualizado' => $updated
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $condoId = $this->getCondominiumId($request);
        $charge = Charge::where('id', $id)->where('condominium_id', $condoId)->firstOrFail();

        $deleted = $charge->delete();

        return response()->json(['message' => 'Cobro eliminado correctamente..', 'success' => $deleted]);
    }

    // ── Unit Charge Overrides ──────────────────────────────────────

    /**
     * List all overrides for a charge, including units WITHOUT override (to show the full list).
     */
    public function overrides(Request $request, $chargeId)
    {
        $condoId = $this->getCondominiumId($request);
        if (!$condoId) {
            return response()->json(['message' => 'No condominium assigned'], 403);
        }

        $charge = Charge::where('id', $chargeId)->where('condominium_id', $condoId)->firstOrFail();

        // Get all units for this condominium
        $units = Unit::where('condominium_id', $condoId)
            ->orderBy('name')
            ->get();

        // Get existing overrides indexed by unit_id
        $overrides = UnitChargeOverride::where('charge_id', $charge->id)
            ->get()
            ->keyBy('unit_id');

        $data = $units->map(function ($unit) use ($charge, $overrides) {
            $override = $overrides->get($unit->id);
            return [
                'unit_id' => $unit->id,
                'unit_name' => $unit->name,
                'unit_floor' => $unit->floor,
                'general_amount' => (float) $charge->amount,
                'override_amount' => $override ? (float) $override->amount : null,
                'has_override' => $override !== null,
                'override_id' => $override?->id,
                'effective_amount' => $override ? (float) $override->amount : (float) $charge->amount,
            ];
        });

        return response()->json([
            'charge' => [
                'id' => $charge->id,
                'name' => $charge->name,
                'amount' => (float) $charge->amount,
                'type' => $charge->type,
            ],
            'data' => $data->values(),
        ]);
    }

    /**
     * Create or update an override for a specific unit.
     */
    public function storeOverride(Request $request, $chargeId)
    {
        $condoId = $this->getCondominiumId($request);
        $charge = Charge::where('id', $chargeId)->where('condominium_id', $condoId)->firstOrFail();

        $request->validate([
            'unit_id' => 'required|exists:units,id',
            'amount' => 'required|numeric|min:0.01',
        ]);

        // Verify unit belongs to the same condominium
        $unit = Unit::where('id', $request->unit_id)
            ->where('condominium_id', $condoId)
            ->firstOrFail();

        $override = UnitChargeOverride::updateOrCreate(
            [
                'charge_id' => $charge->id,
                'unit_id' => $unit->id,
            ],
            [
                'amount' => $request->amount,
                'is_active' => true,
            ]
        );

        return response()->json([
            'message' => 'Cobro específico asignado correctamente',
            'data' => [
                'unit_id' => $unit->id,
                'unit_name' => $unit->name,
                'override_amount' => (float) $override->amount,
                'general_amount' => (float) $charge->amount,
            ],
        ]);
    }

    /**
     * Delete an override for a specific unit (reverts to general charge).
     */
    public function destroyOverride(Request $request, $chargeId, $unitId)
    {
        $condoId = $this->getCondominiumId($request);
        $charge = Charge::where('id', $chargeId)->where('condominium_id', $condoId)->firstOrFail();

        $deleted = UnitChargeOverride::where('charge_id', $charge->id)
            ->where('unit_id', $unitId)
            ->delete();

        return response()->json([
            'message' => $deleted ? 'Cobro específico eliminado, vuelve al cobro general' : 'No había cobro específico',
        ]);
    }

    // ── Immediate Charge Generation ──────────────────────────────────

    /**
     * Generate expenses immediately when a charge is created (if today matches).
     */
    private function generateImmediately(Charge $charge): int
    {
        $today = Carbon::today();
        $currentPeriod = $today->format('Y-m');

        $shouldGenerate = false;

        if ($charge->type === 'unico') {
            $chargeDate = Carbon::parse($charge->charge_date);
            $shouldGenerate = $today->gte($chargeDate) && $today->isSameMonth($chargeDate);
        } else {
            // Recurring: generate if we're on or past the day_of_month this month
            $shouldGenerate = $today->day >= $charge->day_of_month;
        }

        if (!$shouldGenerate)
            return 0;

        $units = Unit::where('condominium_id', $charge->condominium_id)->get();
        $overrides = UnitChargeOverride::where('charge_id', $charge->id)
            ->where('is_active', true)
            ->get()
            ->keyBy('unit_id');

        $months = [
            1 => 'Enero',
            2 => 'Febrero',
            3 => 'Marzo',
            4 => 'Abril',
            5 => 'Mayo',
            6 => 'Junio',
            7 => 'Julio',
            8 => 'Agosto',
            9 => 'Septiembre',
            10 => 'Octubre',
            11 => 'Noviembre',
            12 => 'Diciembre',
        ];

        $dueDate = $today->copy()->endOfMonth();
        $generated = 0;

        foreach ($units as $unit) {
            $exists = UnitExpense::where('charge_id', $charge->id)
                ->where('unit_id', $unit->id)
                ->where('period', $currentPeriod)
                ->exists();

            if ($exists)
                continue;

            $override = $overrides->get($unit->id);
            $amount = $override ? $override->amount : $charge->amount;

            UnitExpense::create([
                'condominium_id' => $charge->condominium_id,
                'unit_id' => $unit->id,
                'charge_id' => $charge->id,
                'period' => $currentPeriod,
                'concept' => "{$charge->name} - {$months[$today->month]} {$today->year}",
                'amount' => $amount,
                'due_date' => $dueDate,
                'status' => 'pendiente',
            ]);

            $generated++;
        }

        // Deactivate one-time charge after generation
        if ($charge->type === 'unico' && $generated > 0) {
            $charge->update(['is_active' => false]);
        }

        return $generated;
    }

    public function charge_list_devolution_user($id)
    {

        $paymentReceipt_pagado_Ids = UnitExpense::where('charge_id', $id)
            ->where('status', 'pagado')
            ->whereNotNull('payment_receipt_id')
            ->distinct()
            ->pluck('payment_receipt_id');

        $paymentReceipt_en_revision_Ids = UnitExpense::where('charge_id', $id)
            ->where('status', 'en_revision')
            ->whereNotNull('payment_receipt_id')
            ->distinct()
            ->pluck('payment_receipt_id');

        $receipts_pagados = PaymentReceipt::with('user:id,name,email')
            ->whereIn('id', $paymentReceipt_pagado_Ids)
            ->get()
            ->map(fn($r) => [
                'id' => $r->id,
                'concept' => $r->concept,
                'amount' => $r->amount,
                'status' => $r->status,
                'user_id' => $r->user_id,
                'user_name' => $r->user?->name,
                'user_email' => $r->user?->email,
            ]);

        $receipts_revision = PaymentReceipt::with('user:id,name,email')
            ->whereIn('id', $paymentReceipt_en_revision_Ids)
            ->get()
            ->map(fn($r) => [
                'id' => $r->id,
                'concept' => $r->concept,
                'amount' => $r->amount,
                'status' => $r->status,
                'user_id' => $r->user_id,
                'user_name' => $r->user?->name,
                'user_email' => $r->user?->email,
            ]);




        return response()->json(['data' => $receipts_pagados, 'revision' => $receipts_revision]);
    }

}
