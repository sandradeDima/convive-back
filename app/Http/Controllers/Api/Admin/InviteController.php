<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminAssignmentService;
use Illuminate\Http\Request;

class InviteController extends Controller
{
    protected $adminAssignmentService;

    public function __construct(AdminAssignmentService $adminAssignmentService)
    {
        $this->adminAssignmentService = $adminAssignmentService;
    }

    /**
     * Store a new admin invitation.
     */
    public function store(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'condominium_id' => 'required|exists:condominiums,id',
        ]);

        $this->adminAssignmentService->assign(
            $request->email,
            $request->condominium_id
        );

        return response()->json([
            'message' => 'Invitación enviada correctamente',
        ]);
    }
}
