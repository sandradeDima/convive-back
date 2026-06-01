<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use App\Models\Condominium;

class AuthController extends Controller
{
    /**
     * Handle API login request.
     */
    public function login(Request $request)
    {
        try {
            Log::info('Login attempt', ['email' => $request->email, 'ip' => $request->ip()]);

            $request->validate([
                'email' => 'required|email',
                'password' => 'required',
            ]);

            $user = User::where('email', $request->email)->first();

            if (!$user || !Hash::check($request->password, $user->password)) {
                Log::warning('Login failed: invalid credentials', ['email' => $request->email, 'ip' => $request->ip()]);
                return response()->json([
                    'message' => 'Credenciales incorrectas',
                ], 401);
            }

            $condominiumIds = Condominium::active()->pluck('id')->toArray();

            if (!$user->hasAccessToManager($condominiumIds)) {
                return response()->json(['message' => 'No tienes permisos en este condominio'], 403);
            }

            // Check for password change requirement
            if ($user->must_change_password) {
                Log::info('Login blocked: password change required', ['user_id' => $user->id, 'email' => $user->email]);
                return response()->json([
                    'message' => 'Se requiere cambio de contraseña.',
                    'require_password_change' => true,
                ], 403);
            }

            $token = $user->createToken('MobileApp')->accessToken;
            $user->load(['profiles.condominium']);

            // Platform admin: inject synthetic profiles for ALL condominiums
            if ($user->is_platform_admin) {
                Log::info('Login successful: platform admin', ['user_id' => $user->id, 'email' => $user->email]);
                $allCondos = \App\Models\Condominium::active()->get();
                $syntheticProfiles = $allCondos->map(fn($condo) => [
                    'id' => 0,
                    'user_id' => $user->id,
                    'condominium_id' => $condo->id,
                    'role' => 'admin',
                    'status' => 'active',
                    'condominium' => $condo,
                ]);
                $userData = $user->toArray();
                $userData['profiles'] = $syntheticProfiles->toArray();
                $userData['is_platform_admin'] = true;

                return response()->json([
                    'user' => $userData,
                    'access_token' => $token,
                    'token_type' => 'Bearer',
                ]);
            }

            Log::info('Login successful', ['user_id' => $user->id, 'email' => $user->email]);

            return response()->json([
                'user' => $user,
                'access_token' => $token,
                'token_type' => 'Bearer',
            ]);
        } catch (\Exception $e) {
            Log::error('Login error', [
                'email' => $request->email,
                'ip' => $request->ip(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json([
                'message' => 'Server Error',
                'error' => $e->getMessage(),
                'file' => $e->getFile() . ':' . $e->getLine(),
            ], 500);
        }
    }

    /**
     * Send invitation to user.
     */
    public function sendInvitation(Request $request)
    {
        return response()->json(['message' => 'Not implemented as endpoint']);
    }

    /**
     * Send invitation logic.
     */
    public function inviteUser(User $user)
    {
        try {
            Log::info('Sending invitation', ['user_id' => $user->id, 'email' => $user->email]);

            $tempPassword = \Illuminate\Support\Str::random(8); // Alphanumeric

            $user->forceFill([
                'password' => Hash::make($tempPassword),
                'must_change_password' => true,
            ])->save();

            $user->notify(new \App\Notifications\InvitationSent($tempPassword));

            Log::info('Invitation sent successfully', ['user_id' => $user->id, 'email' => $user->email]);
        } catch (\Exception $e) {
            Log::error('Invitation error', [
                'user_id' => $user->id,
                'email' => $user->email,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /**
     * Activate account and set new password.
     */
    public function activateAccount(Request $request)
    {
        try {
            Log::info('Account activation attempt', ['email' => $request->email, 'ip' => $request->ip()]);

            $request->validate([
                'email' => 'required|email|exists:users,email',
                'temporary_password' => 'required',
                'new_password' => 'required|min:8|confirmed',
            ]);

            $user = User::where('email', $request->email)->first();

            if (!Hash::check($request->temporary_password, $user->password)) {
                Log::warning('Account activation failed: invalid temporary password', ['user_id' => $user->id, 'email' => $user->email]);
                return response()->json([
                    'message' => 'La contraseña temporal es incorrecta.',
                ], 401);
            }

            $user->forceFill([
                'password' => Hash::make($request->new_password),
                'must_change_password' => false,
            ])->save();

            // Login automatically
            $token = $user->createToken('MobileApp')->accessToken;

            $user->load(['profiles.condominium']);

            Log::info('Account activated successfully', ['user_id' => $user->id, 'email' => $user->email]);

            return response()->json([
                'message' => 'Cuenta activada correctamente.',
                'user' => $user,
                'access_token' => $token,
                'token_type' => 'Bearer',
            ]);
        } catch (\Exception $e) {
            Log::error('Account activation error', [
                'email' => $request->email,
                'ip' => $request->ip(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json(['message' => 'Server Error'], 500);
        }
    }

    /**
     * Send a password reset link for mobile clients.
     */
    public function forgotPassword(Request $request)
    {
        try {
            Log::info('Password reset requested', ['email' => $request->email, 'ip' => $request->ip()]);

            $request->validate([
                'email' => 'required|email',
            ]);

            $status = Password::sendResetLink($request->only('email'));

            if ($status === Password::RESET_LINK_SENT) {
                Log::info('Password reset link sent', ['email' => $request->email, 'ip' => $request->ip()]);

                return response()->json([
                    'message' => __($status),
                ]);
            }

            Log::warning('Password reset failed', [
                'email' => $request->email,
                'ip' => $request->ip(),
                'status' => $status,
            ]);

            return response()->json([
                'message' => __($status),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Password reset request error', [
                'email' => $request->email,
                'ip' => $request->ip(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'Server Error',
            ], 500);
        }
    }

    /**
     * Get the authenticated user.
     */
    public function user(Request $request)
    {
        try {
            $user = $request->user();
            Log::info('User profile requested', ['user_id' => $user->id, 'email' => $user->email]);
            $user->load(['profiles.condominium']);
            return response()->json($user);
        } catch (\Exception $e) {
            Log::error('User profile error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json(['message' => 'Server Error'], 500);
        }
    }
}
