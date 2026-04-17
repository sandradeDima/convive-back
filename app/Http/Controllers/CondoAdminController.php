<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Condominium;
use App\Models\Profile;
use App\Enums\ProfileRole;
use App\Enums\ProfileStatus;
use App\Services\AdminAssignmentService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CondoAdminController extends Controller
{
    protected $adminAssignmentService;

    public function __construct(AdminAssignmentService $adminAssignmentService)
    {
        $this->adminAssignmentService = $adminAssignmentService;
    }

    /**
     * Display a listing of administrators.
     */
    public function index(Request $request): Response
    {
        $search = $request->input('search');

        $admins = User::query()
            ->withCount([
                'profiles' => function ($query) {
                    $query->where('role', ProfileRole::ADMIN);
                }
            ])
            ->where(function ($query) {
                $query->where('is_manager', true)
                    ->orWhereHas('profiles', function ($q) {
                        $q->where('role', ProfileRole::ADMIN);
                    });
            })
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->with([
                'profiles' => function ($query) {
                    $query->where('role', ProfileRole::ADMIN);
                },
                'profiles.condominium'
            ])
            ->orderByDesc('profiles_count')
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'is_manager' => $user->is_manager,
                    'is_platform_admin' => $user->is_platform_admin,
                    'condominiums' => $user->profiles->map(fn($p) => [
                        'id' => $p->condominium->id ?? null,
                        'name' => $p->condominium->name ?? 'N/A',
                    ])->filter(fn($c) => $c['id'] !== null)->values(),
                    'created_at' => $user->created_at,
                ];
            });

        return Inertia::render('condo-admins/Index', [
            'admins' => $admins,
            'filters' => $request->only(['search']),
            'condominiums' => Condominium::active()->get(['id', 'name']),
        ]);
    }

    /**
     * Store a newly created administrator.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email'],
            'condominium_ids' => ['nullable', 'array'],
            'condominium_ids.*' => ['exists:condominiums,id'],
        ]);

        // Check for role conflict: if email belongs to a resident, block it
        $existingUser = User::where('email', $validated['email'])->first();
        if ($existingUser) {
            $hasResidentProfile = Profile::where('user_id', $existingUser->id)
                ->where('role', ProfileRole::RESIDENT)
                ->exists();

            if ($hasResidentProfile) {
                return redirect()->back()->withErrors([
                    'email' => 'Este correo ya tiene una cuenta como residente en la plataforma. No se puede asignar como administrador/gestor.',
                ]);
            }

            // Check if already an admin (to avoid duplicate creation)
            $isAlreadyAdmin = $existingUser->is_manager || Profile::where('user_id', $existingUser->id)
                ->where('role', ProfileRole::ADMIN)
                ->exists();

            if ($isAlreadyAdmin && empty($validated['condominium_ids'])) {
                return redirect()->back()->withErrors([
                    'email' => 'Este administrador ya existe en la plataforma.',
                ]);
            }
        }

        // Only assign to condominiums if any were selected
        if (!empty($validated['condominium_ids'])) {
            foreach ($validated['condominium_ids'] as $condoId) {
                $this->adminAssignmentService->assign(
                    $validated['email'],
                    $condoId,
                    $validated['name']
                );
            }
        } else {
            if (!$existingUser) {
                // Create user without assignments
                User::create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'password' => \Illuminate\Support\Facades\Hash::make(\Illuminate\Support\Str::random(32)),
                    'must_change_password' => true,
                    'is_manager' => true,
                ]);
            }
        }

        return redirect()->back()->with('success', 'Administrador creado correctamente.');
    }

    /**
     * Remove the specified administrator (or their profiles).
     */
    public function destroy(User $condoAdmin)
    {
        // For security, we only delete profiles with role admin. 
        // If the user has no other profiles, they still exist in users table but without access.
        $condoAdmin->profiles()->where('role', ProfileRole::ADMIN)->delete();

        return redirect()->back()->with('success', 'Accesos de administrador removidos.');
    }

    /**
     * Update the specified administrator.
     */
    public function update(Request $request, User $condoAdmin)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', \Illuminate\Validation\Rule::unique('users')->ignore($condoAdmin->id)],
            'condominium_ids' => ['nullable', 'array'],
            'condominium_ids.*' => ['exists:condominiums,id'],
        ]);

        $condoAdmin->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ]);

        // Sincronizar perfiles de administrador
        // 1. Eliminar perfiles de admin actuales
        $condoAdmin->profiles()->where('role', ProfileRole::ADMIN)->delete();

        // 2. Crear nuevos perfiles usando el servicio (solo si hay condominios seleccionados)
        if (!empty($validated['condominium_ids'])) {
            foreach ($validated['condominium_ids'] as $condoId) {
                $this->adminAssignmentService->assign(
                    $condoAdmin->email,
                    $condoId,
                    $condoAdmin->name
                );
            }
        }

        return redirect()->back()->with('success', 'Administrador actualizado correctamente.');
    }
}
