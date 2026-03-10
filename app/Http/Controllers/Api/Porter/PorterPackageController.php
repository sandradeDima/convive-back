<?php

namespace App\Http\Controllers\Api\Porter;

use App\Enums\ProfileRole;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\Traits\ResolvesCondominium;
use App\Models\OrderPackage;
use App\Models\Unit;
use App\Services\PushNotificationService;
use Illuminate\Http\Request;

class PorterPackageController extends Controller
{
    use ResolvesCondominium;

    /**
     * List packages for the porter's condominium.
     */
    public function index(Request $request)
    {
        $condoId = $this->getCondominiumId($request);
        if (!$condoId) {
            return response()->json(['message' => 'No condominium assigned'], 403);
        }

        $query = OrderPackage::forCondominium($condoId)
            ->orderByDesc('received_at');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $packages = $query->get()->map(fn($p) => $this->formatPackage($p));

        return response()->json(['data' => $packages]);
    }

    /**
     * Register a new package received by the porter.
     */
    public function store(Request $request)
    {
        $condoId = $this->getCondominiumId($request);
        if (!$condoId) {
            return response()->json(['message' => 'No condominium assigned'], 403);
        }

        $validated = $request->validate([
            'carrier'        => ['required', 'string', 'max:100'],
            'resident_name'  => ['required', 'string', 'max:255'],
            'unit_number'    => ['required', 'string', 'max:50'],
            'description'    => ['nullable', 'string', 'max:500'],
            'notes'          => ['nullable', 'string', 'max:500'],
        ]);

        // Try to link to unit by name
        $unit = Unit::where('condominium_id', $condoId)
            ->where('name', $validated['unit_number'])
            ->first();

        $package = OrderPackage::create([
            'condominium_id' => $condoId,
            'unit_id'        => $unit?->id,
            'resident_name'  => $validated['resident_name'],
            'unit_number'    => $validated['unit_number'],
            'description'    => $validated['description'] ?? 'Sin descripción',
            'carrier'        => $validated['carrier'],
            'notes'          => $validated['notes'] ?? null,
            'status'         => 'pendiente',
            'received_at'    => now(),
            'received_by'    => $request->user()->id,
        ]);

        // Push notification to unit residents
        if ($package->unit_id) {
            try {
                $pushService = new PushNotificationService();
                $pushService->sendToUnit(
                    $package->unit_id,
                    '📦 Paquete recibido',
                    "Tienes un paquete de {$package->carrier} en portería",
                    ['type' => 'package'],
                    $condoId
                );
            } catch (\Exception $e) {}
        }

        return response()->json([
            'message' => 'Paquete registrado correctamente',
            'data'    => $this->formatPackage($package),
        ], 201);
    }

    /**
     * Mark a package as delivered to the resident.
     */
    public function deliver(Request $request, $id)
    {
        $condoId = $this->getCondominiumId($request);

        $package = OrderPackage::forCondominium($condoId)
            ->pending()
            ->find($id);

        if (!$package) {
            return response()->json([
                'message' => 'Paquete no encontrado o ya entregado',
            ], 404);
        }

        $package->update([
            'status'       => 'entregado',
            'delivered_at' => now(),
            'delivered_by' => $request->user()->id,
        ]);

        // Push notification to unit residents
        if ($package->unit_id) {
            try {
                $pushService = new PushNotificationService();
                $pushService->sendToUnit(
                    $package->unit_id,
                    '✅ Paquete entregado',
                    "Tu paquete de {$package->carrier} ha sido entregado",
                    ['type' => 'package'],
                    $condoId
                );
            } catch (\Exception $e) {}
        }

        return response()->json([
            'message' => 'Paquete entregado correctamente',
            'data'    => $this->formatPackage($package->fresh()),
        ]);
    }

    /**
     * Get units list for the dropdown (autocomplete when registering).
     */
    public function units(Request $request)
    {
        $condoId = $this->getCondominiumId($request);
        if (!$condoId) {
            return response()->json(['message' => 'No condominium assigned'], 403);
        }

        $units = Unit::where('condominium_id', $condoId)
            ->with(['profiles' => function ($q) {
                $q->where('role', ProfileRole::RESIDENT)
                  ->with('user:id,name');
            }])
            ->orderBy('name')
            ->get()
            ->map(function ($unit) {
                $residents = $unit->profiles->map(fn($p) => $p->user->name ?? '')->filter()->values();
                return [
                    'id'        => $unit->id,
                    'name'      => $unit->name,
                    'residents' => $residents,
                ];
            });

        return response()->json(['data' => $units]);
    }

    // ── Helpers ─────────────────────────────────────────

    private function formatPackage(OrderPackage $p): array
    {
        return [
            'id'            => $p->id,
            'condominium_id' => $p->condominium_id,
            'resident_name' => $p->resident_name,
            'unit_number'   => $p->unit?->name ?? $p->unit_number,
            'description'   => $p->description,
            'carrier'       => $p->carrier,
            'status'        => $p->status,
            'notes'         => $p->notes,
            'received_at'   => $p->received_at?->toIso8601String(),
            'delivered_at'  => $p->delivered_at?->toIso8601String(),
            'created_at'    => $p->created_at?->toIso8601String(),
        ];
    }
}
