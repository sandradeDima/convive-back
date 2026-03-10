<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\Traits\ResolvesCondominium;
use App\Models\UnitExpense;
use App\Models\PaymentReceipt;
use App\Models\Unit;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    use ResolvesCondominium;

    public function stats(Request $request)
    {
        $condoId = $this->getCondominiumId($request);

        if (!$condoId) {
            return response()->json(['message' => 'No condominium assigned'], 403);
        }

        // Morosos: units with at least one overdue expense
        $morosos = Unit::where('condominium_id', $condoId)
            ->whereHas('unitExpenses', function ($q) {
                $q->where('status', 'pendiente')->where('due_date', '<', now());
            })->count();

        // Reclamos pendientes
        $reclamosPendientes = 0;
        if (\Schema::hasTable('complaints')) {
            $reclamosPendientes = \DB::table('complaints')
                ->where('condominium_id', $condoId)
                ->where('status', 'pendiente')
                ->count();
        }

        // Reservas activas (hoy o futuras)
        $reservasActivas = 0;
        if (\Schema::hasTable('reservations')) {
            $reservasActivas = \DB::table('reservations')
                ->where('condominium_id', $condoId)
                ->where('date', '>=', now()->toDateString())
                ->count();
        }

        // Comprobantes pendientes de revisión
        $comprobantesPendientes = PaymentReceipt::where('condominium_id', $condoId)
            ->where('status', 'pendiente')
            ->count();

        // Unidades totales & al día
        $totalUnits = Unit::where('condominium_id', $condoId)->count();
        $unitsAlDia = $totalUnits - $morosos;

        return response()->json([
            'morosos' => $morosos,
            'reclamos' => $reclamosPendientes,
            'reservas' => $reservasActivas,
            'comprobantes' => $comprobantesPendientes,
            'total_units' => $totalUnits,
            'units_al_dia' => $unitsAlDia,
        ]);
    }
}
