<?php

namespace App\Http\Controllers\Api\Auth;

use App\Models\User;
use App\Support\AuthLogContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ActivationController
{
    /**
     * Activate user account by setting permanent password.
     */
    public function activate(Request $request)
    {
        Log::info('Mobile activation request received', AuthLogContext::request($request));

        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'temp_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);
        Log::info('Mobile activation validation passed', AuthLogContext::request($request));

        // Find user
        $user = User::where('email', $validated['email'])->first();
        Log::info('Mobile activation user lookup completed', array_merge(
            AuthLogContext::request($request),
            ['user_found' => $user !== null]
        ));

        // Verify temporary password
        if (!Hash::check($validated['temp_password'], $user->password)) {
            Log::warning('Mobile activation rejected due to invalid temporary password', AuthLogContext::user($user));
            throw ValidationException::withMessages([
                'temp_password' => ['Credencial temporal incorrecta.'],
            ]);
        }

        Log::info('Mobile activation temporary password verified', AuthLogContext::user($user));

        // Update user with permanent password
        $user->update([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ]);
        $user->refresh();
        Log::info('Mobile activation password updated', AuthLogContext::user($user));

        // Generate token (Passport)
        Log::info('Mobile activation token creation started', AuthLogContext::user($user));
        $tokenResult = $user->createToken('Personal Access Token');
        $token = $tokenResult->accessToken;
        Log::info('Mobile activation token created', array_merge(
            AuthLogContext::user($user),
            ['token_length' => strlen($token)]
        ));

        // Load relationships
        $user->load('profiles.condominium');
        Log::info('Mobile activation response ready', AuthLogContext::user($user));

        return response()->json([
            'user' => $user,
            'access_token' => $token,
            'token_type' => 'Bearer',
        ]);
    }
}
