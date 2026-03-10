<?php

namespace App\Http\Controllers\Api\Porter;

use App\Enums\ProfileRole;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\Traits\ResolvesCondominium;
use App\Models\Unit;
use Illuminate\Http\Request;

class PorterDirectoryController extends Controller
{
    use ResolvesCondominium;

    /**
     * List all units with residents, vehicles, and pets for the porter's condominium.
     */
    public function index(Request $request)
    {
        $condoId = $this->getCondominiumId($request);
        if (!$condoId) {
            return response()->json(['message' => 'No condominium assigned'], 403);
        }

        $search = $request->query('search');

        $query = Unit::where('condominium_id', $condoId)
            ->with([
                'profiles' => function ($q) {
                    $q->where('role', ProfileRole::RESIDENT)
                      ->with('user:id,name,email');
                },
                'vehicles:id,unit_id,brand,model,color,plate',
                'pets:id,unit_id,name,type,breed',
            ])
            ->orderBy('name');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhereHas('profiles', function ($pq) use ($search) {
                      $pq->where('role', ProfileRole::RESIDENT)
                        ->whereHas('user', function ($uq) use ($search) {
                            $uq->where('name', 'like', "%{$search}%");
                        });
                  });
            });
        }

        $units = $query->get()->map(function ($unit) {
            return [
                'id' => $unit->id,
                'name' => $unit->name,
                'floor' => $unit->floor,
                'type' => $unit->type?->value,
                'status' => $unit->status?->value,
                'intercom' => $unit->intercom,
                'residents' => $unit->profiles->map(function ($profile) {
                    return [
                        'id' => $profile->user_id,
                        'name' => $profile->user->name ?? '',
                        'email' => $profile->user->email ?? '',
                        'phone' => $profile->phone,
                        'occupant_type' => $profile->occupant_type,
                    ];
                }),
                'vehicles' => $unit->vehicles->map(function ($v) {
                    return [
                        'id' => $v->id,
                        'plate' => $v->plate,
                        'brand' => $v->brand,
                        'model' => $v->model,
                        'color' => $v->color,
                    ];
                }),
                'pets' => $unit->pets->map(function ($p) {
                    return [
                        'id' => $p->id,
                        'name' => $p->name,
                        'type' => $p->type?->value ?? $p->type,
                        'breed' => $p->breed,
                    ];
                }),
            ];
        });

        return response()->json(['data' => $units]);
    }
}
