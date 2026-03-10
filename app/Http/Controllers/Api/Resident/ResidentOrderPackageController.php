<?php

namespace App\Http\Controllers\Api\Resident;

use App\Http\Controllers\Controller;
use App\Models\OrderPackage;
use App\Models\User;
use App\Services\PushNotificationService;
use Illuminate\Http\Request;

class ResidentOrderPackageController extends Controller
{
    /**
     * List packages for the resident's unit.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $profile = $user->profiles()->where('role', 'resident')->first();

        if (!$profile) {
            return response()->json(['message' => 'No resident profile found'], 403);
        }

        $query = OrderPackage::forCondominium($profile->condominium_id)
            ->with('unit:id,name')
            ->orderByDesc('received_at');

        // Filter only packages for the resident's unit
        if ($profile->unit_id) {
            $query->where('unit_id', $profile->unit_id);
        } else {
            // If no unit, try matching by user_id
            $query->where('user_id', $user->id);
        }

        // Optional status filter
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $orders = $query->get()->map(fn($o) => $this->formatOrder($o));

        return response()->json([
            'message' => 'Packages retrieved successfully',
            'data'    => $orders,
        ]);
    }

    /**
     * Show a single package.
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();
        $profile = $user->profiles()->where('role', 'resident')->first();

        if (!$profile) {
            return response()->json(['message' => 'No resident profile found'], 403);
        }

        $order = OrderPackage::forCondominium($profile->condominium_id)
            ->with('unit:id,name')
            ->where(function ($q) use ($profile, $user) {
                $q->where('unit_id', $profile->unit_id)
                  ->orWhere('user_id', $user->id);
            })
            ->find($id);

        if (!$order) {
            return response()->json(['message' => 'Package not found'], 404);
        }

        return response()->json([
            'message' => 'Package retrieved successfully',
            'data'    => $this->formatOrder($order),
        ]);
    }

    /**
     * Create a delivery notification (resident notifies guard about incoming delivery).
     */
    public function notifyDelivery(Request $request)
    {
        $user = $request->user();
        $profile = $user->profiles()->where('role', 'resident')->first();

        if (!$profile) {
            return response()->json(['message' => 'No resident profile found'], 403);
        }

        $validated = $request->validate([
            'carrier'     => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'notes'       => ['nullable', 'string', 'max:500'],
        ]);

        $order = OrderPackage::create([
            'condominium_id' => $profile->condominium_id,
            'user_id'        => $user->id,
            'unit_id'        => $profile->unit_id,
            'resident_name'  => $user->name,
            'unit_number'    => $profile->unit?->name ?? '',
            'description'    => $validated['description'] ?? 'Delivery notificado por residente',
            'carrier'        => $validated['carrier'],
            'notes'          => $validated['notes'] ?? null,
            'status'         => 'pendiente',
            'received_at'    => now(),
            'received_by'    => $user->id,
        ]);

        $order->load('unit:id,name');

        // Push notification to porters
        try {
            $pushService = new PushNotificationService();
            $porters = User::whereHas('profiles', function ($q) use ($profile) {
                $q->where('condominium_id', $profile->condominium_id)
                    ->where('role', 'guard');
            })->whereNotNull('fcm_token')->get();

            $unitName = $profile->unit?->name ?? 'sin unidad';
            foreach ($porters as $porter) {
                $pushService->sendToUser(
                    $porter->id,
                    '📦 Paquete esperado',
                    "{$user->name} ({$unitName}) espera un paquete de {$validated['carrier']}",
                    ['type' => 'package'],
                    $profile->condominium_id
                );
            }
        } catch (\Exception $e) {}

        return response()->json([
            'message' => 'Notificación enviada al guardia',
            'data'    => $this->formatOrder($order),
        ], 201);
    }

    /**
     * Resident confirms they received the package.
     */
    public function confirmReceived(Request $request, $id)
    {
        $user = $request->user();
        $profile = $user->profiles()->where('role', 'resident')->first();

        if (!$profile) {
            return response()->json(['message' => 'No resident profile found'], 403);
        }

        $order = OrderPackage::forCondominium($profile->condominium_id)
            ->where(function ($q) use ($profile, $user) {
                $q->where('unit_id', $profile->unit_id)
                  ->orWhere('user_id', $user->id);
            })
            ->pending()
            ->find($id);

        if (!$order) {
            return response()->json(['message' => 'Package not found or already delivered'], 404);
        }

        $order->update([
            'status'       => 'entregado',
            'delivered_at' => now(),
            'delivered_by' => $user->id,
        ]);

        return response()->json([
            'message' => 'Paquete marcado como recibido',
            'data'    => $this->formatOrder($order->fresh()),
        ]);
    }

    // ── Helpers ─────────────────────────────────────────

    private function formatOrder(OrderPackage $order): array
    {
        return [
            'id'            => $order->id,
            'resident_name' => $order->resident_name,
            'unit_number'   => $order->unit?->name ?? $order->unit_number,
            'description'   => $order->description,
            'carrier'       => $order->carrier,
            'status'        => $order->status,
            'notes'         => $order->notes,
            'received_at'   => $order->received_at?->toIso8601String(),
            'delivered_at'  => $order->delivered_at?->toIso8601String(),
            'created_at'    => $order->created_at?->toIso8601String(),
        ];
    }
}
