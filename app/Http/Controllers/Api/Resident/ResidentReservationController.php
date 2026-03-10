<?php

namespace App\Http\Controllers\Api\Resident;

use App\Http\Controllers\Controller;
use App\Models\CommonArea;
use App\Models\Reservation;
use Illuminate\Http\Request;

class ResidentReservationController extends Controller
{
    /**
     * List common areas for the resident's condominium.
     */
    public function areas(Request $request)
    {
        $profile = $this->getProfile($request);
        if (!$profile) {
            return response()->json(['message' => 'No resident profile found'], 403);
        }

        $areas = CommonArea::where('condominium_id', $profile->condominium_id)
            ->where('status', '!=', 'inactive')
            ->orderBy('name')
            ->get()
            ->map(fn($a) => $this->formatArea($a));

        return response()->json([
            'message' => 'Common areas retrieved',
            'data'    => $areas,
        ]);
    }

    /**
     * List the resident's reservations.
     */
    public function myReservations(Request $request)
    {
        $user = $request->user();
        $profile = $this->getProfile($request);
        if (!$profile) {
            return response()->json(['message' => 'No resident profile found'], 403);
        }

        $reservations = Reservation::forCondominium($profile->condominium_id)
            ->where('user_id', $user->id)
            ->with(['commonArea:id,name'])
            ->orderByDesc('date')
            ->orderByDesc('start_time')
            ->get()
            ->map(fn($r) => $this->formatReservation($r));

        return response()->json([
            'message' => 'Reservations retrieved',
            'data'    => $reservations,
        ]);
    }

    /**
     * Get occupied slots for a given area and date.
     */
    public function occupiedSlots(Request $request, $areaId)
    {
        $profile = $this->getProfile($request);
        if (!$profile) {
            return response()->json(['message' => 'No resident profile found'], 403);
        }

        $request->validate([
            'date' => 'required|date',
        ]);

        $reservations = Reservation::forCondominium($profile->condominium_id)
            ->where('common_area_id', $areaId)
            ->where('date', $request->input('date'))
            ->whereIn('status', ['pendiente', 'aprobada'])
            ->select('start_time', 'end_time', 'status')
            ->get()
            ->map(fn($r) => [
                'start_time' => substr($r->start_time, 0, 5),
                'end_time'   => substr($r->end_time, 0, 5),
                'status'     => $r->status,
            ]);

        return response()->json([
            'message' => 'Occupied slots retrieved',
            'data'    => $reservations,
        ]);
    }

    /**
     * Create a new reservation.
     */
    public function store(Request $request)
    {
        $user = $request->user();
        $profile = $this->getProfile($request);
        if (!$profile) {
            return response()->json(['message' => 'No resident profile found'], 403);
        }

        $validated = $request->validate([
            'common_area_id' => 'required|integer|exists:common_areas,id',
            'date'           => 'required|date|after_or_equal:today',
            'start_time'     => 'required|date_format:H:i',
            'end_time'       => 'required|date_format:H:i|after:start_time',
            'notes'          => 'nullable|string|max:500',
        ]);

        // Check the area belongs to the condominium
        $area = CommonArea::where('condominium_id', $profile->condominium_id)
            ->where('status', 'active')
            ->find($validated['common_area_id']);

        if (!$area) {
            return response()->json(['message' => 'Area not available'], 404);
        }

        // Check for time conflicts
        $conflict = Reservation::forCondominium($profile->condominium_id)
            ->where('common_area_id', $validated['common_area_id'])
            ->where('date', $validated['date'])
            ->whereIn('status', ['pendiente', 'aprobada'])
            ->where(function ($q) use ($validated) {
                $q->where(function ($q2) use ($validated) {
                    $q2->where('start_time', '<', $validated['end_time'])
                       ->where('end_time', '>', $validated['start_time']);
                });
            })
            ->exists();

        if ($conflict) {
            return response()->json([
                'message' => 'Ya existe una reserva en ese horario',
            ], 422);
        }

        $reservation = Reservation::create([
            'common_area_id' => $validated['common_area_id'],
            'user_id'        => $user->id,
            'condominium_id' => $profile->condominium_id,
            'date'           => $validated['date'],
            'start_time'     => $validated['start_time'],
            'end_time'       => $validated['end_time'],
            'status'         => 'pendiente',
            'notes'          => $validated['notes'] ?? null,
        ]);

        $reservation->load('commonArea:id,name');

        return response()->json([
            'message' => 'Reserva creada exitosamente',
            'data'    => $this->formatReservation($reservation),
        ], 201);
    }

    /**
     * Cancel a reservation (only if pending or approved).
     */
    public function cancel(Request $request, $id)
    {
        $user = $request->user();
        $profile = $this->getProfile($request);
        if (!$profile) {
            return response()->json(['message' => 'No resident profile found'], 403);
        }

        $reservation = Reservation::forCondominium($profile->condominium_id)
            ->where('user_id', $user->id)
            ->whereIn('status', ['pendiente', 'aprobada'])
            ->find($id);

        if (!$reservation) {
            return response()->json(['message' => 'Reservation not found or cannot be cancelled'], 404);
        }

        $reservation->update(['status' => 'cancelada']);

        return response()->json([
            'message' => 'Reserva cancelada',
            'data'    => $this->formatReservation($reservation->fresh()->load('commonArea:id,name')),
        ]);
    }

    // ── Helpers ─────────────────────────────────────────

    private function getProfile(Request $request)
    {
        return $request->user()->profiles()->where('role', 'resident')->first();
    }

    private function formatArea(CommonArea $area): array
    {
        return [
            'id'           => $area->id,
            'name'         => $area->name,
            'description'  => $area->description,
            'status'       => $area->status,
            'pricing_type' => $area->pricing_type,
            'price'        => (float) $area->price,
            'open_time'    => $area->open_time,
            'close_time'   => $area->close_time,
            'capacity'     => $area->capacity,
            'conditions'   => $area->conditions,
            'image_url'    => $area->image_path
                ? url('storage/' . $area->image_path)
                : null,
        ];
    }

    private function formatReservation(Reservation $reservation): array
    {
        return [
            'id'             => $reservation->id,
            'common_area_id' => $reservation->common_area_id,
            'area_name'      => $reservation->commonArea?->name ?? '',
            'date'           => $reservation->date->toDateString(),
            'start_time'     => substr($reservation->start_time, 0, 5),
            'end_time'       => substr($reservation->end_time, 0, 5),
            'status'         => $reservation->status,
            'notes'          => $reservation->notes,
            'admin_notes'    => $reservation->admin_notes,
            'created_at'     => $reservation->created_at?->toIso8601String(),
        ];
    }

    /**
     * Get the condominium's payment QR image URL.
     */
    public function paymentQR(Request $request)
    {
        $profile = $this->getProfile($request);
        if (!$profile) {
            return response()->json(['message' => 'No resident profile found'], 403);
        }

        $condominium = \App\Models\Condominium::find($profile->condominium_id);

        return response()->json([
            'message' => 'Payment QR retrieved',
            'data' => [
                'payment_qr_url' => $condominium?->payment_qr_path
                    ? asset('storage/' . $condominium->payment_qr_path)
                    : null,
            ],
        ]);
    }
}
