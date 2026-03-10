<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\Traits\ResolvesCondominium;
use App\Models\Charge;
use App\Models\Unit;
use App\Models\UnitChargeOverride;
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

        return response()->json([
            'message' => 'Cobro creado correctamente',
            'data' => $charge,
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

        $charge->update(['is_active' => !$charge->is_active]);

        return response()->json([
            'message' => $charge->is_active ? 'Cobro activado' : 'Cobro desactivado',
            'data' => $charge,
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $condoId = $this->getCondominiumId($request);
        $charge = Charge::where('id', $id)->where('condominium_id', $condoId)->firstOrFail();

        $charge->delete();

        return response()->json(['message' => 'Cobro eliminado correctamente']);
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
}
