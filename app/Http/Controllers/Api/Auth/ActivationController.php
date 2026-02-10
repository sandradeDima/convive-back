<?php

namespace App\Http\Controllers\Api\Auth;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ActivationController
{
    /**
     * Activate user account by setting permanent password.
     */
    public function activate(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'temp_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        // Find user
        $user = User::where('email', $validated['email'])->first();

        // Verify temporary password
        if (!Hash::check($validated['temp_password'], $user->password)) {
            throw ValidationException::withMessages([
                'temp_password' => ['Credencial temporal incorrecta.'],
            ]);
        }

        // Update user with permanent password
        $user->update([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ]);

        // Generate token (Passport)
        $tokenResult = $user->createToken('Personal Access Token');
        $token = $tokenResult->accessToken;

        // Load relationships
        $user->load('profiles.condominium');

        return response()->json([
            'user' => $user,
            'access_token' => $token,
            'token_type' => 'Bearer',
        ]);
    }
}
