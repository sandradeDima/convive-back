<?php

namespace App\Http\Controllers\Api\Resident;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\Traits\ResolvesCondominium;
use App\Models\Complaint;
use App\Models\Unit;
use App\Models\User;
use App\Services\PushNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ResidentComplaintController extends Controller
{
    use ResolvesCondominium;

    /**
     * List complaints for the authenticated resident.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $complaints = Complaint::where('user_id', $user->id)
            ->with('unit:id,name')
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'data' => $complaints->map(fn($c) => [
                'id' => $c->id,
                'title' => $c->title,
                'description' => $c->description,
                'status' => $c->status,
                'unit_name' => $c->unit?->name ?? 'N/A',
                'resolution_note' => $c->resolution_note,
                'rejection_note' => $c->rejection_note,
                'resolved_at' => $c->resolved_at?->toIso8601String(),
                'created_at' => $c->created_at->toIso8601String(),
            ]),
        ]);
    }

    /**
     * Create a new complaint.
     */
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string|min:10',
        ]);

        $user = $request->user();

        // Get user's condominium and unit
        $condominium = $this->getCondominium($request);
        if (!$condominium) {
            return response()->json(['message' => 'No condominium assigned'], 403);
        }

        // Try to find the user's unit
        $unit = Unit::where('condominium_id', $condominium->id)
            ->whereHas('residents', function ($q) use ($user) {
                $q->where('users.id', $user->id);
            })
            ->first();

        $complaint = Complaint::create([
            'condominium_id' => $condominium->id,
            'user_id' => $user->id,
            'unit_id' => $unit?->id,
            'title' => $request->title,
            'description' => $request->description,
            'status' => 'pendiente',
        ]);

        // Push notification to admins
        try {
            $pushService = new PushNotificationService();
            $admins = User::whereHas('profiles', function ($q) use ($condominium) {
                $q->where('condominium_id', $condominium->id)
                    ->where('role', 'admin');
            })->whereNotNull('fcm_token')->get();

            foreach ($admins as $admin) {
                $pushService->sendToUser(
                    $admin->id,
                    '📩 Nueva queja recibida',
                    "{$user->name}: {$complaint->title}",
                    ['type' => 'complaint'],
                    $condominium->id
                );
            }
        } catch (\Exception $e) {
            Log::error('Push notification failed: ' . $e->getMessage());
        }

        return response()->json([
            'message' => 'Reclamo enviado exitosamente',
            'data' => [
                'id' => $complaint->id,
                'title' => $complaint->title,
                'description' => $complaint->description,
                'status' => $complaint->status,
                'unit_name' => $unit?->name ?? 'N/A',
                'created_at' => $complaint->created_at->toIso8601String(),
            ],
        ], 201);
    }
}
