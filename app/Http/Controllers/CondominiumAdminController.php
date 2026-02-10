<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Condominium;
use App\Models\Profile;
use App\Models\User;
use App\Enums\ProfileRole;
use App\Services\AdminAssignmentService;
use Illuminate\Http\Request;

class CondominiumAdminController extends Controller
{
    protected $adminAssignmentService;

    public function __construct(AdminAssignmentService $adminAssignmentService)
    {
        $this->adminAssignmentService = $adminAssignmentService;
    }

    /**
     * Store a newly created administrator profile for a condominium.
     */
    public function store(Request $request, Condominium $condominium)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'name' => ['required', 'string', 'max:255'],
        ]);

        $user = $this->adminAssignmentService->assign(
            $validated['email'],
            $condominium->id,
            $validated['name']
        );

        return back()->with('success', "Administrador {$user->name} asignado correctamente.");
    }

    /**
     * Remove the specified administrator profile from a condominium.
     */
    public function destroy(Condominium $condominium, User $user)
    {
        Profile::where('user_id', $user->id)
            ->where('condominium_id', $condominium->id)
            ->where('role', ProfileRole::ADMIN)
            ->delete();

        return back()->with('success', 'Administrador removido del condominio.');
    }
}
