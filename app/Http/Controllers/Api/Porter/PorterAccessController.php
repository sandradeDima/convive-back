<?php

namespace App\Http\Controllers\Api\Porter;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\Traits\ResolvesCondominium;
use App\Models\AccessLog;
use App\Models\Unit;
use App\Models\VisitorInvitation;
use App\Models\VisitorInvitationLog;
use App\Services\PushNotificationService;
use Illuminate\Http\Request;

class PorterAccessController extends Controller
{
    use ResolvesCondominium;

    /**
     * List access logs (active first, then today's history).
     */
    public function index(Request $request)
    {
        $condoId = $this->getCondominiumId($request);
        if (!$condoId) {
            return response()->json(['message' => 'No condominium assigned'], 403);
        }

        $query = AccessLog::forCondominium($condoId)
            ->orderByDesc('entry_at');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $logs = $query->get()->map(fn($l) => $this->formatLog($l));

        return response()->json(['data' => $logs]);
    }

    /**
     * Register a new entry (manual).
     */
    public function store(Request $request)
    {
        $condoId = $this->getCondominiumId($request);
        if (!$condoId) {
            return response()->json(['message' => 'No condominium assigned'], 403);
        }

        $validated = $request->validate([
            'visitor_name'  => ['required', 'string', 'max:255'],
            'visitor_dni'   => ['nullable', 'string', 'max:50'],
            'unit_name'     => ['required', 'string', 'max:50'],
            'type'          => ['required', 'in:visita,delivery,tecnico,otro'],
            'plate'         => ['nullable', 'string', 'max:20'],
            'notes'         => ['nullable', 'string', 'max:500'],
            'invitation_id' => ['nullable', 'integer', 'exists:visitor_invitations,id'],
        ]);

        // Try to link to unit by name
        $unit = Unit::where('condominium_id', $condoId)
            ->where('name', $validated['unit_name'])
            ->first();

        $log = AccessLog::create([
            'condominium_id' => $condoId,
            'unit_id'        => $unit?->id,
            'unit_name'      => $validated['unit_name'],
            'visitor_name'   => $validated['visitor_name'],
            'visitor_dni'    => $validated['visitor_dni'] ?? null,
            'type'           => $validated['type'],
            'plate'          => $validated['plate'] ?? null,
            'notes'          => $validated['notes'] ?? null,
            'status'         => 'activo',
            'entry_at'       => now(),
            'registered_by'  => $request->user()->id,
        ]);

        // If this entry came from a QR invitation, create the traceability log
        if (!empty($validated['invitation_id'])) {
            $invitation = VisitorInvitation::find($validated['invitation_id']);
            if ($invitation) {
                VisitorInvitationLog::create([
                    'visitor_invitation_id' => $invitation->id,
                    'entry_time'            => now(),
                    'guard_name'            => $request->user()->name,
                    'entrant_name'          => $validated['visitor_name'],
                    'entrant_document'      => $validated['visitor_dni'] ?? null,
                    'vehicle_plate'         => $validated['plate'] ?? null,
                ]);
                $invitation->increment('use_count');

                // Push notification to the resident who created the invitation
                try {
                    $pushService = new PushNotificationService();
                    $visitorName = $validated['visitor_name'];
                    $pushService->sendToUser(
                        $invitation->user_id,
                        '👋 Tu visita llegó',
                        "{$visitorName} acaba de ingresar al condominio",
                        ['type' => 'visitor'],
                        $condoId
                    );
                } catch (\Exception $e) {
                    // Don't fail entry registration if push fails
                }
            }
        }

        return response()->json([
            'message' => 'Ingreso registrado correctamente',
            'data'    => $this->formatLog($log),
        ], 201);
    }

    /**
     * Register exit for an active log.
     */
    public function registerExit(Request $request, $id)
    {
        $condoId = $this->getCondominiumId($request);

        $log = AccessLog::forCondominium($condoId)
            ->active()
            ->find($id);

        if (!$log) {
            return response()->json([
                'message' => 'Registro no encontrado o ya con salida',
            ], 404);
        }

        $log->update([
            'status'             => 'salida',
            'exit_at'            => now(),
            'exit_registered_by' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'Salida registrada correctamente',
            'data'    => $this->formatLog($log->fresh()),
        ]);
    }

    /**
     * Get today's summary stats.
     */
    public function stats(Request $request)
    {
        $condoId = $this->getCondominiumId($request);
        if (!$condoId) {
            return response()->json(['message' => 'No condominium assigned'], 403);
        }

        $today = now()->startOfDay();

        $active = AccessLog::forCondominium($condoId)->active()->count();
        $todayTotal = AccessLog::forCondominium($condoId)
            ->where('entry_at', '>=', $today)
            ->count();
        $todayExited = AccessLog::forCondominium($condoId)
            ->exited()
            ->where('entry_at', '>=', $today)
            ->count();

        return response()->json([
            'data' => [
                'active'       => $active,
                'today_total'  => $todayTotal,
                'today_exited' => $todayExited,
            ],
        ]);
    }

    /**
     * Scan a QR code and return invitation data for confirmation.
     */
    public function scanQR(Request $request)
    {
        $condoId = $this->getCondominiumId($request);
        if (!$condoId) {
            return response()->json(['message' => 'No condominium assigned'], 403);
        }

        $request->validate([
            'qr_code' => ['required', 'string'],
        ]);

        $invitation = VisitorInvitation::with(['unit', 'user'])
            ->where('condominium_id', $condoId)
            ->where('qr_code', $request->input('qr_code'))
            ->first();

        if (!$invitation) {
            return response()->json([
                'valid'   => false,
                'message' => 'Código QR no encontrado en este condominio',
            ], 404);
        }

        // Check computed status
        $status = $invitation->computed_status;

        if ($status === 'revoked') {
            return response()->json([
                'valid'   => false,
                'message' => 'Esta invitación ha sido revocada',
            ], 422);
        }

        if ($status === 'expired') {
            return response()->json([
                'valid'   => false,
                'message' => 'Esta invitación ha expirado',
            ], 422);
        }

        if ($status === 'used') {
            return response()->json([
                'valid'   => false,
                'message' => 'Esta invitación ya alcanzó su límite de usos',
            ], 422);
        }

        // Check allowed day
        $today = now()->dayOfWeekIso; // 1 (Mon) to 7 (Sun)
        if (!empty($invitation->allowed_days) && !in_array($today, $invitation->allowed_days)) {
            return response()->json([
                'valid'   => false,
                'message' => 'Esta invitación no es válida para el día de hoy',
            ], 422);
        }

        return response()->json([
            'valid' => true,
            'data'  => [
                'invitation_id'    => $invitation->id,
                'invitation_type'  => $invitation->type,
                'visitor_name'     => $invitation->type === 'open' ? null : ($invitation->visitor_name ?? 'Invitado'),
                'visitor_dni'      => $invitation->document_number,
                'unit_name'        => $invitation->unit?->name ?? '',
                'type'             => 'visita',
                'plate'            => $invitation->vehicle_plate,
                'vehicle_model'    => $invitation->vehicle_model,
                'invited_by'       => $invitation->user?->name ?? '',
                'expiry_date'      => $invitation->expiry_date?->format('d/m/Y'),
                'uses_remaining'   => $invitation->limit_count
                    ? ($invitation->limit_count - $invitation->use_count)
                    : null,
            ],
        ]);
    }

    // ── Helpers ─────────────────────────────────────────

    private function formatLog(AccessLog $log): array
    {
        return [
            'id'            => $log->id,
            'visitor_name'  => $log->visitor_name,
            'visitor_dni'   => $log->visitor_dni,
            'unit_name'     => $log->unit?->name ?? $log->unit_name,
            'type'          => $log->type,
            'plate'         => $log->plate,
            'notes'         => $log->notes,
            'status'        => $log->status,
            'entry_at'      => $log->entry_at?->toIso8601String(),
            'exit_at'       => $log->exit_at?->toIso8601String(),
            'created_at'    => $log->created_at?->toIso8601String(),
        ];
    }
}
