<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\Traits\ResolvesCondominium;
use App\Models\OrderPackage;
use App\Models\Unit;
use App\Services\PushNotificationService;
use Illuminate\Http\Request;

class OrderPackageController extends Controller
{
    use ResolvesCondominium;
    /**
     * List all order/packages for the condominium.
     */
    public function index(Request $request)
    {
        $condominiumId = $this->getCondominiumId($request);

        if (!$condominiumId) {
            return response()->json(['message' => 'No condominium context found'], 400);
        }

        $query = OrderPackage::forCondominium($condominiumId)
            ->with('unit:id,name')
            ->orderByDesc('received_at');

        // Optional filters
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $orders = $query->get()->map(fn($o) => $this->formatOrder($o));

        return response()->json([
            'message' => 'Orders retrieved successfully',
            'data'    => $orders,
        ]);
    }

    /**
     * Show a single order/package.
     */
    public function show(Request $request, $id)
    {
        $condominiumId = $this->getCondominiumId($request);
        $order = OrderPackage::forCondominium($condominiumId)
            ->with('unit:id,name')
            ->find($id);

        if (!$order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        return response()->json([
            'message' => 'Order retrieved successfully',
            'data'    => $this->formatOrder($order),
        ]);
    }

    /**
     * Register a new package (admin registers when a package arrives).
     */
    public function store(Request $request)
    {
        $condominiumId = $this->getCondominiumId($request);

        if (!$condominiumId) {
            return response()->json(['message' => 'No condominium context found'], 400);
        }

        $validated = $request->validate([
            'resident_name' => ['required', 'string', 'max:255'],
            'unit_id'       => ['nullable', 'integer', 'exists:units,id'],
            'unit_number'   => ['nullable', 'string', 'max:50'],
            'description'   => ['nullable', 'string', 'max:500'],
            'carrier'       => ['nullable', 'string', 'max:100'],
            'notes'         => ['nullable', 'string', 'max:500'],
            'user_id'       => ['nullable', 'integer', 'exists:users,id'],
        ]);

        // Auto-populate unit_number from unit name if unit_id is provided
        $unitNumber = $validated['unit_number'] ?? '';
        if (!empty($validated['unit_id'])) {
            $unit = Unit::find($validated['unit_id']);
            if ($unit) {
                $unitNumber = $unit->name;
            }
        }

        $order = OrderPackage::create([
            'condominium_id' => $condominiumId,
            'user_id'        => $validated['user_id'] ?? null,
            'unit_id'        => $validated['unit_id'] ?? null,
            'resident_name'  => $validated['resident_name'],
            'unit_number'    => $unitNumber,
            'description'    => $validated['description'] ?? 'Sin descripción',
            'carrier'        => $validated['carrier'] ?? 'Otro',
            'notes'          => $validated['notes'] ?? null,
            'status'         => 'pendiente',
            'received_at'    => now(),
            'received_by'    => $request->user()->id,
        ]);

        $order->load('unit:id,name');

        // Push notification to unit residents
        if ($order->unit_id) {
            try {
                $pushService = new PushNotificationService();
                $carrier = $order->carrier ?? 'un transportista';
                $pushService->sendToUnit(
                    $order->unit_id,
                    '📦 Paquete recibido',
                    "Tienes un paquete de {$carrier} en portería",
                    ['type' => 'package'],
                    $condominiumId
                );
            } catch (\Exception $e) {
                // Don't fail package creation if push fails
            }
        }

        return response()->json([
            'message' => 'Package registered successfully',
            'data'    => $this->formatOrder($order),
        ], 201);
    }

    /**
     * Mark a package as delivered.
     */
    public function markDelivered(Request $request, $id)
    {
        $condominiumId = $this->getCondominiumId($request);
        $order = OrderPackage::forCondominium($condominiumId)
            ->pending()
            ->find($id);

        if (!$order) {
            return response()->json(['message' => 'Order not found or already delivered'], 404);
        }

        $order->update([
            'status'       => 'entregado',
            'delivered_at' => now(),
            'delivered_by' => $request->user()->id,
        ]);

        // Push notification: package delivered
        if ($order->unit_id) {
            try {
                $pushService = new PushNotificationService();
                $pushService->sendToUnit(
                    $order->unit_id,
                    '✅ Paquete entregado',
                    "Tu paquete de {$order->carrier} ha sido entregado",
                    ['type' => 'package'],
                    $condominiumId
                );
            } catch (\Exception $e) {}
        }

        return response()->json([
            'message' => 'Package marked as delivered',
            'data'    => $this->formatOrder($order->fresh()),
        ]);
    }

    // ── Helpers ─────────────────────────────────────────

    private function formatOrder(OrderPackage $order): array
    {
        return [
            'id'             => $order->id,
            'condominium_id' => $order->condominium_id,
            'user_id'        => $order->user_id,
            'unit_id'        => $order->unit_id,
            'resident_name'  => $order->resident_name,
            'unit_number'    => $order->unit?->name ?? $order->unit_number,
            'description'    => $order->description,
            'carrier'        => $order->carrier,
            'status'         => $order->status,
            'notes'          => $order->notes,
            'received_at'    => $order->received_at?->toIso8601String(),
            'delivered_at'   => $order->delivered_at?->toIso8601String(),
            'created_at'     => $order->created_at?->toIso8601String(),
        ];
    }
}
