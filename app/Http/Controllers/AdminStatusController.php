<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class AdminStatusController extends Controller
{
    /**
     * Check if an admin email needs an invitation.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function checkStatus(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $user = User::where('email', $request->email)->first();

        // User needs invite if:
        // 1. User doesn't exist (new user)
        // 2. User exists but must change password (invited but not activated)
        $needsInvite = !$user || $user->must_change_password;

        return response()->json([
            'needs_invite' => $needsInvite,
        ]);
    }
}
