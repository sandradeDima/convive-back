<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\Traits\ResolvesCondominium;
use App\Models\Complaint;
use App\Services\PushNotificationService;
use Illuminate\Http\Request;

class ComplaintController extends Controller
{
    use ResolvesCondominium;

    /**
     * List complaints for the condominium, optionally filter by status.
     */
    public function index(Request $request)
    {
        $condominiumId = $this->getCondominiumId($request);
        if (!$condominiumId) {
            return response()->json(['message' => 'No condominium assigned'], 403);
        }

        $query = Complaint::where('condominium_id', $condominiumId)
            ->with(['user:id,name,email', 'unit:id,name'])
            ->orderByDesc('created_at');

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $complaints = $query->get();

        return response()->json([
            'data' => $complaints->map(fn($c) => $this->formatComplaint($c)),
        ]);
    }

    /**
     * Show a single complaint detail.
     */
    public function show(Request $request, $id)
    {
        $condominiumId = $this->getCondominiumId($request);
        if (!$condominiumId) {
            return response()->json(['message' => 'No condominium assigned'], 403);
        }

        $complaint = Complaint::where('condominium_id', $condominiumId)
            ->with(['user:id,name,email', 'unit:id,name'])
            ->findOrFail($id);

        return response()->json([
            'data' => $this->formatComplaint($complaint),
        ]);
    }

    /**
     * Update the status of a complaint (resolve or discard).
     */
    public function updateStatus(Request $request, $id)
    {
        $condominiumId = $this->getCondominiumId($request);
        if (!$condominiumId) {
            return response()->json(['message' => 'No condominium assigned'], 403);
        }

        $request->validate([
            'status' => 'required|in:atendido,descartado,en_proceso',
            'note' => 'nullable|string|max:1000',
        ]);

        $complaint = Complaint::where('condominium_id', $condominiumId)->findOrFail($id);

        $complaint->status = $request->status;

        if ($request->status === 'atendido') {
            $complaint->resolution_note = $request->note;
            $complaint->resolved_at = now();
        } elseif ($request->status === 'descartado') {
            $complaint->rejection_note = $request->note;
        }

        $complaint->save();

        // Push notification: complaint status updated
        try {
            $pushService = new PushNotificationService();
            $statusMsg = match ($request->status) {
                'atendido' => '✅ Tu queja fue atendida',
                'descartado' => '❌ Tu queja fue descartada',
                'en_proceso' => '🔄 Tu queja está en proceso',
                default => 'Actualización de queja',
            };
            $pushService->sendToUser(
                $complaint->user_id,
                $statusMsg,
                $complaint->title,
                ['type' => 'complaint'],
                $condominiumId
            );
        } catch (\Exception $e) {}

        $complaint->load(['user:id,name,email', 'unit:id,name']);

        return response()->json([
            'message' => 'Estado actualizado exitosamente',
            'data' => $this->formatComplaint($complaint),
        ]);
    }

    private function formatComplaint(Complaint $c): array
    {
        return [
            'id' => $c->id,
            'title' => $c->title,
            'description' => $c->description,
            'status' => $c->status,
            'resident_name' => $c->user?->name ?? 'Desconocido',
            'resident_email' => $c->user?->email ?? '',
            'unit_name' => $c->unit?->name ?? 'N/A',
            'resolution_note' => $c->resolution_note,
            'rejection_note' => $c->rejection_note,
            'resolved_at' => $c->resolved_at?->toIso8601String(),
            'created_at' => $c->created_at->toIso8601String(),
            'updated_at' => $c->updated_at->toIso8601String(),
        ];
    }
}
