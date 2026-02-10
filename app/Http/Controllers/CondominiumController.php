<?php

namespace App\Http\Controllers;

use App\Models\Condominium;
use App\Http\Requests\CondominiumStoreRequest;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;

use Illuminate\Support\Facades\Storage;

class CondominiumController extends Controller
{
    /**
     * Display a listing of the condominiums.
     */
    public function index(\Illuminate\Http\Request $request): Response
    {
        $query = Condominium::query();

        // If NOT a Platform Admin, filter by assigned condominiums only
        if (! $request->user()->isPlatformAdmin()) {
            $query->whereHas('profiles', function($q) use ($request) {
                $q->where('user_id', $request->user()->id)
                  ->where('role', \App\Enums\ProfileRole::ADMIN);
            });
        }

        // Load relationships and prepare data
        $condominiums = $query->with(['profiles' => function ($query) {
            $query->where('role', \App\Enums\ProfileRole::ADMIN);
        }, 'profiles.user'])->latest()->get()->map(function ($condo) {
            return array_merge($condo->toArray(), [
                'logo_url' => $condo->logo_url,
                'admins' => $condo->profiles
                    ->where('role', \App\Enums\ProfileRole::ADMIN)
                    ->map(fn($p) => $p->user)
                    ->filter()
                    ->values()
            ]);
        });

        return Inertia::render('condominiums/Index', [
            'condominiums' => $condominiums,
        ]);
    }

    /**
     * Store a newly created condominium in storage.
     */
    public function store(CondominiumStoreRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('logo')) {
            $data['logo_path'] = $request->file('logo')->store('logos', 'public');
        }

        Condominium::create($data);

        return redirect()->route('condominiums.index')
            ->with('success', 'Condominio creado correctamente.');
    }

    /**
     * Display the specified condominium.
     */
    public function show(Condominium $condominium): Response
    {
        $condominium->load([
            'units',
            'profiles' => function ($query) {
                $query->where('role', \App\Enums\ProfileRole::ADMIN);
            },
            'profiles.user'
        ]);

        return Inertia::render('condominiums/Show', [
            'condominium' => array_merge($condominium->toArray(), [
                'logo_url' => $condominium->logo_url,
                'admins' => $condominium->profiles
                    ->map(fn($p) => $p->user)
                    ->filter()
                    ->values(),
                'units_count' => $condominium->units->count(),
                // Aquí podríamos añadir más conteos como residentes
                'residents_count' => \App\Models\Profile::where('condominium_id', $condominium->id)
                    ->where('role', \App\Enums\ProfileRole::RESIDENT)
                    ->count(),
            ]),
        ]);
    }

    /**
     * Show the form for editing the specified condominium.
     */
    public function edit(Condominium $condominium): Response
    {
        $condominium->load(['profiles' => function ($query) {
            $query->where('role', \App\Enums\ProfileRole::ADMIN);
        }, 'profiles.user']);

        return Inertia::render('condominiums/Edit', [
            'condominium' => array_merge($condominium->toArray(), [
                'logo_url' => $condominium->logo_url,
                'admins' => $condominium->profiles
                    ->where('role', \App\Enums\ProfileRole::ADMIN)
                    ->map(fn($p) => $p->user)
                    ->filter()
                    ->values()
            ]),
        ]);
    }

    /**
     * Update the specified condominium in storage.
     */
    public function update(Condominium $condominium, CondominiumStoreRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('logo')) {
            // Eliminar logo anterior si existe
            if ($condominium->logo_path) {
                Storage::disk('public')->delete($condominium->logo_path);
            }
            $data['logo_path'] = $request->file('logo')->store('logos', 'public');
        }

        $condominium->update($data);

        return redirect()->route('condominiums.index')
            ->with('success', 'Condominio actualizado correctamente.');
    }
}
