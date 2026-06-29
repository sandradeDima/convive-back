<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\Traits\ResolvesCondominium;
use App\Models\Notice;
use App\Models\Unit;
use App\Services\PushNotificationService;
use Illuminate\Http\Request;

class NoticeController extends Controller
{
    use ResolvesCondominium;

    /**
     * List all notices for the condominium.
     */
    public function index(Request $request)
    {
        $condoId = $this->getCondominiumId($request);
        if (!$condoId) {
            return response()->json(['message' => 'No condominium assigned'], 403);
        }

        $query = Notice::forCondominium($condoId)
            ->with(['author:id,name', 'units:id,name'])
            ->orderBy('created_at', 'desc');

        // Optional type filter
        if ($request->has('type') && in_array($request->type, ['aviso', 'comunicado', 'urgente'])) {
            $query->where('type', $request->type);
        }

        $notices = $query->paginate(20);


        $items = collect($notices->items())->map(function ($notice) {

            $data = $notice->toArray();

            $data['created_at'] = $notice->created_at
                ->timezone('America/La_Paz')
                ->format('Y-m-d H:i:s');

            $data['updated_at'] = $notice->updated_at
                ->timezone('America/La_Paz')
                ->format('Y-m-d H:i:s');

            return $data;
        });
        /*
        $items = collect($notices->items())->map(function ($notice) {
            $notice->created_at_bo = $notice->created_at
                ->timezone('America/La_Paz')
                ->format('Y-m-d H:i:s');

            $notice->updated_at_bo = $notice->updated_at
                ->timezone('America/La_Paz')
                ->format('Y-m-d H:i:s');

            return $notice;
        });  */


        return response()->json([
            //'data' => $notices->items(),
            'data' => $items,
            'meta' => [
                'current_page' => $notices->currentPage(),
                'last_page' => $notices->lastPage(),
                'per_page' => $notices->perPage(),
                'total' => $notices->total(),
            ],
        ]);
    }

    /**
     * Show a single notice.
     */
    public function show(Request $request, $id)
    {
        $condoId = $this->getCondominiumId($request);
        $notice = Notice::forCondominium($condoId)
            ->with(['author:id,name', 'units:id,name'])
            ->findOrFail($id);

        return response()->json(['data' => $notice]);
    }

    /**
     * Create a new notice.
     */
    public function store(Request $request)
    {
        $condoId = $this->getCondominiumId($request);
        if (!$condoId) {
            return response()->json(['message' => 'No condominium assigned'], 403);
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'body' => 'required|string',
            'type' => 'required|in:aviso,comunicado,urgente',
            'target' => 'required|in:all,specific',
            'unit_ids' => 'required_if:target,specific|array',
            'unit_ids.*' => 'exists:units,id',
        ]);

        $notice = Notice::create([
            'condominium_id' => $condoId,
            'created_by' => $request->user()->id,
            'title' => $request->title,
            //'body' => $request->body,   
            'body' => $request->input('body'),
            'type' => $request->type,
            'target' => $request->target,
        ]);

        // Attach specific units if target is 'specific'
        if ($request->target === 'specific' && $request->unit_ids) {
            // Verify units belong to this condominium
            $validUnitIds = Unit::where('condominium_id', $condoId)
                ->whereIn('id', $request->unit_ids)
                ->pluck('id');
            $notice->units()->attach($validUnitIds);
        }

        $notice->load(['author:id,name', 'units:id,name']);

        // Push notification to residents
        try {
            $pushService = new PushNotificationService();
            $emoji = $request->type === 'urgente' ? '🚨' : '📢';
            if ($request->target === 'specific' && $request->unit_ids) {
                foreach ($request->unit_ids as $unitId) {
                    $pushService->sendToUnit(
                        $unitId,
                        "{$emoji} {$notice->title}",
                        \Illuminate\Support\Str::limit($notice->body, 100),
                        ['type' => 'notice'],
                        $condoId
                    );
                }
            } else {
                $pushService->sendToCondominium(
                    $condoId,
                    "{$emoji} {$notice->title}",
                    \Illuminate\Support\Str::limit($notice->body, 100),
                    ['type' => 'notice']
                );
            }
        } catch (\Exception $e) {
        }

        return response()->json([
            'message' => 'Aviso creado correctamente',
            'data' => $notice,
        ], 201);
    }

    /**
     * Delete a notice.
     */
    public function destroy(Request $request, $id)
    {
        $condoId = $this->getCondominiumId($request);
        $notice = Notice::forCondominium($condoId)->findOrFail($id);

        $notice->delete();

        return response()->json(['message' => 'Aviso eliminado correctamente']);
    }

    /**
     * Get all units for unit selector (when creating a notice).
     */
    public function units(Request $request)
    {
        $condoId = $this->getCondominiumId($request);
        if (!$condoId) {
            return response()->json(['message' => 'No condominium assigned'], 403);
        }

        $units = Unit::where('condominium_id', $condoId)
            ->orderBy('name')
            ->get(['id', 'name', 'floor']);

        return response()->json(['data' => $units]);
    }
}
