<?php

namespace App\Http\Controllers;

use App\Models\Condominium;
use App\Http\Requests\CondominiumStoreRequest;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;

use App\Models\Profile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use App\Services\AdminAssignmentService;

class CondominiumController extends Controller
{
    protected $adminAssignmentService;

    public function __construct(AdminAssignmentService $adminAssignmentService)
    {
        $this->adminAssignmentService = $adminAssignmentService;
    }
    /**
     * Display a listing of the condominiums.
     */
    public function index(\Illuminate\Http\Request $request): Response
    {
        $search = $request->input('search');

        $query = Condominium::query()
            // Filtro de búsqueda global
            ->when($search, function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });

        if (!$request->user()->isPlatformAdmin()) {
            $query->whereHas('profiles', function ($q) use ($request) {
                $q->where('user_id', $request->user()->id)
                    ->where('role', \App\Enums\ProfileRole::ADMIN);
            });
        }

        $condominiums = $query->with(['profiles.user'])
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(function ($condo) {
                return array_merge($condo->toArray(), [
                    'logo_url' => $condo->logo_url,
                    'admins' => $condo->profiles->map(fn($p) => $p->user)->filter()->values()
                ]);
            });

        return Inertia::render('condominiums/Index', [
            'condominiums' => $condominiums,
            'filters' => $request->only(['search']), // Devolvemos el filtro actual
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
        $condominium->load([
            'profiles' => function ($query) {
                $query->where('role', \App\Enums\ProfileRole::ADMIN);
            },
            'profiles.user'
        ]);

        $alreadyAssignedUserIds = $condominium->profiles()
            ->where('role', \App\Enums\ProfileRole::ADMIN)
            ->pluck('user_id');

        $availableAdmins = \App\Models\User::isManagerOrPlatformAdmin()
            ->whereNotIn('id', $alreadyAssignedUserIds)
            ->get(['id', 'name', 'email']);

        $administradores = Profile::where('condominium_id', $condominium->id)
            ->where('role', \App\Enums\ProfileRole::ADMIN)
            ->get();

        return Inertia::render('condominiums/Edit', [
            'condominium' => array_merge($condominium->toArray(), [
                'logo_url' => $condominium->logo_url,
                'admins' => $condominium->profiles
                    ->where('role', \App\Enums\ProfileRole::ADMIN)
                    ->map(fn($p) => $p->user)
                    ->filter()
                    ->values(),
                'administradores' => $administradores,
            ]),
            'availableAdmins' => $availableAdmins,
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
    public function assign(Request $request, Condominium $condominium)
    {
        $adminId = $request->input('admin_id');
        $user = \App\Models\User::findOrFail($adminId);

        $this->adminAssignmentService->assign(
            $user->email,
            $condominium->id,
            $user->name
        );

        return back()->with('success', 'Admin asignado con éxito');
    }

    /**
     * Remove the specified administrator profile from a condominium.
     */
    public function removeAdmin(Condominium $condominium, \App\Models\User $user)
    {
        Profile::where('user_id', $user->id)
            ->where('condominium_id', $condominium->id)
            ->where('role', \App\Enums\ProfileRole::ADMIN)
            ->delete();

        return back()->with('success', 'Administrador removido del condominio.');
    }
}
