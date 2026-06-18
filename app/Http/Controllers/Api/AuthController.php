<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Condominium;
use App\Models\User;
use App\Support\AuthLogContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;

class AuthController extends Controller
{
    /**
     * Handle API login request.
     */
    public function login(Request $request)
    {
        try {
            Log::info('Mobile login request received', AuthLogContext::request($request));

            Log::info('Mobile login validation started', AuthLogContext::request($request));
            $request->validate([
                'email' => 'required|email',
                'password' => 'required',
            ]);
            Log::info('Mobile login validation passed', AuthLogContext::request($request));

            $user = User::where('email', $request->email)->first();
            Log::info('Mobile login user lookup completed', array_merge(
                AuthLogContext::request($request),
                ['user_found' => $user !== null]
            ));

            if (!$user || !Hash::check($request->password, $user->password)) {
                Log::warning('Mobile login rejected due to invalid credentials', AuthLogContext::request($request));
                return response()->json([
                    'message' => 'Credenciales incorrectas',
                ], 401);
            }

            Log::info('Mobile login password verification passed', AuthLogContext::user($user));

            $condominiumIds = Condominium::active()->pluck('id')->toArray();
            Log::info('Mobile login condominium scope resolved', array_merge(
                AuthLogContext::user($user),
                ['active_condominium_count' => count($condominiumIds)]
            ));

            if (!$user->hasAccessToManager($condominiumIds)) {
                Log::warning('Mobile login rejected due to condominium access check', AuthLogContext::user($user));
                return response()->json(['message' => 'No tienes permisos en este condominio'], 403);
            }

            // Check for password change requirement
            if ($user->must_change_password) {
                Log::info('Mobile login requires password change', AuthLogContext::user($user));
                return response()->json([
                    'message' => 'Se requiere cambio de contraseña.',
                    'require_password_change' => true,
                ], 403);
            }

            Log::info('Mobile login token creation started', AuthLogContext::user($user));
            $token = $user->createToken('MobileApp')->accessToken;
            Log::info('Mobile login token created', array_merge(
                AuthLogContext::user($user),
                ['token_length' => strlen($token)]
            ));

            $user->load(['profiles.condominium']);
            Log::info('Mobile login user relationships loaded', AuthLogContext::user($user));

            // Platform admin: inject synthetic profiles for ALL condominiums
            if ($user->is_platform_admin) {
                Log::info('Mobile login detected platform admin user', AuthLogContext::user($user));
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

                Log::info('Mobile login response ready for platform admin', array_merge(
                    AuthLogContext::user($user),
                    ['synthetic_profile_count' => $syntheticProfiles->count()]
                ));

                return response()->json([
                    'user' => $userData,
                    'access_token' => $token,
                    'token_type' => 'Bearer',
                ]);
            }

            Log::info('Mobile login response ready', AuthLogContext::user($user));

            return response()->json([
                'user' => $user,
                'access_token' => $token,
                'token_type' => 'Bearer',
            ]);
        } catch (\Exception $e) {
            Log::error('Mobile login error', array_merge(
                AuthLogContext::request($request),
                [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]
            ));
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
            Log::info('Legacy account activation request received', AuthLogContext::request($request));

            $request->validate([
                'email' => 'required|email|exists:users,email',
                'temporary_password' => 'required',
                'new_password' => 'required|min:8|confirmed',
            ]);

            Log::info('Legacy account activation validation passed', AuthLogContext::request($request));

            $user = User::where('email', $request->email)->first();
            Log::info('Legacy account activation user lookup completed', array_merge(
                AuthLogContext::request($request),
                ['user_found' => $user !== null]
            ));

            if (!Hash::check($request->temporary_password, $user->password)) {
                Log::warning('Legacy account activation rejected due to invalid temporary password', AuthLogContext::user($user));
                return response()->json([
                    'message' => 'La contraseña temporal es incorrecta.',
                ], 401);
            }

            Log::info('Legacy account activation password verification passed', AuthLogContext::user($user));
            $user->forceFill([
                'password' => Hash::make($request->new_password),
                'must_change_password' => false,
            ])->save();
            $user->refresh();
            Log::info('Legacy account activation password updated', AuthLogContext::user($user));

            // Login automatically
            Log::info('Legacy account activation token creation started', AuthLogContext::user($user));
            $token = $user->createToken('MobileApp')->accessToken;
            Log::info('Legacy account activation token created', array_merge(
                AuthLogContext::user($user),
                ['token_length' => strlen($token)]
            ));

            $user->load(['profiles.condominium']);

            Log::info('Legacy account activation response ready', AuthLogContext::user($user));

            return response()->json([
                'message' => 'Cuenta activada correctamente.',
                'user' => $user,
                'access_token' => $token,
                'token_type' => 'Bearer',
            ]);
        } catch (\Exception $e) {
            Log::error('Legacy account activation error', array_merge(
                AuthLogContext::request($request),
                [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]
            ));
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
