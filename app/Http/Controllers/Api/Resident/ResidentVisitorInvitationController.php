<?php

namespace App\Http\Controllers\Api\Resident;

use App\Http\Controllers\Controller;
use App\Models\VisitorInvitation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ResidentVisitorInvitationController extends Controller
{
    /**
     * List all visitor invitations for the current resident's unit.
     */
    public function index()
    {
        $user = Auth::user();
        $profile = $user->profiles()->where('role', 'resident')->first();

        if (!$profile || !$profile->unit_id) {
            return response()->json(['message' => 'No unit assigned'], 403);
        }

        $invitations = VisitorInvitation::where('unit_id', $profile->unit_id)
            ->with('logs')
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($inv) {
                $inv->status = $inv->computed_status;
                return $inv;
            });

        // Split into active vs history
        $active = $invitations->filter(fn($i) => $i->status === 'active')->values();
        $history = $invitations->filter(fn($i) => $i->status !== 'active')->values();

        return response()->json([
            'data' => [
                'active' => $active,
                'history' => $history,
            ],
        ]);
    }

    /**
     * Create a new visitor invitation.
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $profile = $user->profiles()->where('role', 'resident')->first();

        if (!$profile || !$profile->unit_id) {
            return response()->json(['message' => 'No unit assigned'], 403);
        }

        $validated = $request->validate([
            'type' => 'required|in:specific,open',
            'visitor_name' => 'required|string|max:255',
            'document_number' => 'nullable|string|max:50',
            'start_date' => 'required|date',
            'expiry_date' => 'nullable|date|after_or_equal:start_date',
            'limit_count' => 'nullable|integer|min:1',
            'allowed_days' => 'nullable|array',
            'allowed_days.*' => 'integer|between:1,7',
            'vehicle_plate' => 'nullable|string|max:20',
            'vehicle_model' => 'nullable|string|max:100',
        ]);

        $invitation = VisitorInvitation::create([
            'unit_id' => $profile->unit_id,
            'user_id' => $user->id,
            'condominium_id' => $profile->condominium_id,
            'type' => $validated['type'],
            'visitor_name' => $validated['visitor_name'],
            'document_number' => $validated['document_number'] ?? null,
            'status' => 'active',
            'start_date' => $validated['start_date'],
            'expiry_date' => $validated['expiry_date'] ?? null,
            'limit_count' => $validated['limit_count'] ?? null,
            'allowed_days' => $validated['allowed_days'] ?? null,
            'vehicle_plate' => $validated['vehicle_plate'] ?? null,
            'vehicle_model' => $validated['vehicle_model'] ?? null,
        ]);

        $invitation->load('logs');

        return response()->json([
            'data' => $invitation,
            'message' => 'Invitación creada exitosamente',
        ], 201);
    }

    /**
     * Get a single visitor invitation with logs.
     */
    public function show($id)
    {
        $user = Auth::user();
        $profile = $user->profiles()->where('role', 'resident')->first();

        $invitation = VisitorInvitation::where('unit_id', $profile->unit_id)
            ->with('logs')
            ->findOrFail($id);

        $invitation->status = $invitation->computed_status;

        return response()->json([
            'data' => $invitation,
        ]);
    }

    /**
     * Revoke a visitor invitation.
     */
    public function revoke($id)
    {
        $user = Auth::user();
        $profile = $user->profiles()->where('role', 'resident')->first();

        $invitation = VisitorInvitation::where('unit_id', $profile->unit_id)
            ->findOrFail($id);

        if ($invitation->status === 'revoked') {
            return response()->json(['message' => 'La invitación ya fue revocada'], 422);
        }

        $invitation->update(['status' => 'revoked']);

        return response()->json([
            'data' => $invitation->fresh()->load('logs'),
            'message' => 'Invitación revocada exitosamente',
        ]);
    }
}
