<?php

namespace App\Http\Controllers\Api\Resident;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ResidentProfileController extends Controller
{
    /**
     * Get the current resident's profile info.
     */
    public function show(Request $request)
    {
        $user = $request->user();
        $profile = $user->profiles()
            ->where('role', 'resident')
            ->with(['condominium', 'unit'])
            ->first();

        return response()->json([
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $profile->phone ?? null,
                'condominium' => $profile?->condominium ? [
                    'id' => $profile->condominium->id,
                    'name' => $profile->condominium->name,
                ] : null,
                'unit' => $profile?->unit ? [
                    'id' => $profile->unit->id,
                    'name' => $profile->unit->name,
                ] : null,
            ],
        ]);
    }

    /**
     * Update the resident's personal data.
     */
    public function update(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|max:255|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:20',
        ]);

        // Update user fields
        if (isset($validated['name'])) {
            $user->name = $validated['name'];
        }
        if (isset($validated['email'])) {
            $user->email = $validated['email'];
        }
        $user->save();

        // Update phone on profile
        if (array_key_exists('phone', $validated)) {
            $profile = $user->profiles()->where('role', 'resident')->first();
            if ($profile) {
                $profile->phone = $validated['phone'];
                $profile->save();
            }
        }

        return response()->json([
            'message' => 'Perfil actualizado correctamente',
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ]);
    }

    /**
     * Change the resident's password.
     */
    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:6|confirmed',
        ]);

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'message' => 'La contraseña actual es incorrecta',
            ], 422);
        }

        $user->update([
            'password' => Hash::make($request->new_password),
        ]);

        return response()->json([
            'message' => 'Contraseña actualizada correctamente',
        ]);
    }
}
