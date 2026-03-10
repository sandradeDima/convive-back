<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\Traits\ResolvesCondominium;
use App\Models\Reservation;
use App\Services\PushNotificationService;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    use ResolvesCondominium;
    /**
     * List upcoming reservations (pendiente + aprobada) for the condominium.
     */
    public function index(Request $request)
    {
        $condominiumId = $this->getCondominiumId($request);

        if (!$condominiumId) {
            return response()->json(['message' => 'No condominium context found'], 400);
        }

        $query = Reservation::forCondominium($condominiumId)
            ->upcoming()
            ->with(['commonArea:id,name', 'user:id,name'])
            ->orderBy('date')
            ->orderBy('start_time');

        // Optional filters
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('common_area_id')) {
            $query->where('common_area_id', $request->input('common_area_id'));
        }

        $reservations = $query->get()->map(fn($r) => $this->formatReservation($r));

        return response()->json([
            'message' => 'Reservations retrieved successfully',
            'data'    => $reservations,
        ]);
    }

    /**
     * Show a single reservation.
     */
    public function show(Request $request, $id)
    {
        $condominiumId = $this->getCondominiumId($request);
        $reservation = Reservation::forCondominium($condominiumId)
            ->with(['commonArea:id,name', 'user:id,name', 'reviewer:id,name'])
            ->find($id);

        if (!$reservation) {
            return response()->json(['message' => 'Reservation not found'], 404);
        }

        return response()->json([
            'message' => 'Reservation retrieved successfully',
            'data'    => $this->formatReservation($reservation),
        ]);
    }

    /**
     * Past and rejected reservations (history).
     */
    public function history(Request $request)
    {
        $condominiumId = $this->getCondominiumId($request);

        if (!$condominiumId) {
            return response()->json(['message' => 'No condominium context found'], 400);
        }

        $reservations = Reservation::forCondominium($condominiumId)
            ->past()
            ->with(['commonArea:id,name', 'user:id,name'])
            ->orderByDesc('date')
            ->orderByDesc('start_time')
            ->get()
            ->map(fn($r) => $this->formatReservation($r));

        return response()->json([
            'message' => 'Reservation history retrieved successfully',
            'data'    => $reservations,
        ]);
    }

    /**
     * Approve a pending reservation.
     */
    public function approve(Request $request, $id)
    {
        $condominiumId = $this->getCondominiumId($request);
        $reservation = Reservation::forCondominium($condominiumId)
            ->pending()
            ->find($id);

        if (!$reservation) {
            return response()->json(['message' => 'Reservation not found or not pending'], 404);
        }

        $reservation->update([
            'status'      => 'aprobada',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'admin_notes' => $request->input('admin_notes'),
        ]);

        // Push notification: reservation approved
        try {
            $pushService = new PushNotificationService();
            $pushService->sendToUser(
                $reservation->user_id,
                '✅ Reservación aprobada',
                "Tu reservación de {$reservation->commonArea->name} fue aprobada",
                ['type' => 'reservation'],
                $condominiumId
            );
        } catch (\Exception $e) {}

        return response()->json([
            'message' => 'Reservation approved successfully',
            'data'    => $this->formatReservation($reservation->fresh()->load(['commonArea:id,name', 'user:id,name'])),
        ]);
    }

    /**
     * Reject a pending reservation.
     */
    public function reject(Request $request, $id)
    {
        $condominiumId = $this->getCondominiumId($request);
        $reservation = Reservation::forCondominium($condominiumId)
            ->pending()
            ->find($id);

        if (!$reservation) {
            return response()->json(['message' => 'Reservation not found or not pending'], 404);
        }

        $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $reservation->update([
            'status'      => 'rechazada',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'admin_notes' => $request->input('admin_notes'),
        ]);

        // Push notification: reservation rejected
        try {
            $pushService = new PushNotificationService();
            $reason = $request->input('admin_notes') ? ": {$request->input('admin_notes')}" : '';
            $pushService->sendToUser(
                $reservation->user_id,
                '❌ Reservación rechazada',
                "Tu reservación de {$reservation->commonArea->name} fue rechazada{$reason}",
                ['type' => 'reservation'],
                $condominiumId
            );
        } catch (\Exception $e) {}

        return response()->json([
            'message' => 'Reservation rejected successfully',
            'data'    => $this->formatReservation($reservation->fresh()->load(['commonArea:id,name', 'user:id,name'])),
        ]);
    }

    // ── Helpers ─────────────────────────────────────────

    private function formatReservation(Reservation $reservation): array
    {
        return [
            'id'              => $reservation->id,
            'common_area_id'  => $reservation->common_area_id,
            'user_id'         => $reservation->user_id,
            'condominium_id'  => $reservation->condominium_id,
            'date'            => $reservation->date->toDateString(),
            'start_time'      => substr($reservation->start_time, 0, 5),
            'end_time'        => substr($reservation->end_time, 0, 5),
            'status'          => $reservation->status,
            'notes'           => $reservation->notes,
            'admin_notes'     => $reservation->admin_notes,
            'reviewed_at'     => $reservation->reviewed_at?->toIso8601String(),
            'area_name'       => $reservation->commonArea?->name ?? '',
            'user_name'       => $reservation->user?->name ?? '',
            'reviewer_name'   => $reservation->reviewer?->name,
            'created_at'      => $reservation->created_at?->toIso8601String(),
        ];
    }
}
