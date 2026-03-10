<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\ProfileRole;
use App\Enums\ProfileStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\Traits\ResolvesCondominium;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PorterController extends Controller
{
    use ResolvesCondominium;

    /**
     * List all porters for the current condominium.
     */
    public function index(Request $request)
    {
        $condoId = $this->getCondominiumId($request);
        if (!$condoId) {
            return response()->json(['message' => 'No condominium assigned'], 403);
        }

        $porters = Profile::where('condominium_id', $condoId)
            ->where('role', ProfileRole::GUARD)
            ->with('user:id,name,email')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($profile) {
                return [
                    'id' => $profile->id,
                    'user_id' => $profile->user_id,
                    'name' => $profile->user->name ?? '',
                    'email' => $profile->user->email ?? '',
                    'status' => $profile->status->value,
                    'created_at' => $profile->created_at,
                ];
            });

        return response()->json(['data' => $porters]);
    }

    /**
     * Create a new porter (user + guard profile).
     */
    public function store(Request $request)
    {
        $condoId = $this->getCondominiumId($request);
        if (!$condoId) {
            return response()->json(['message' => 'No condominium assigned'], 403);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'password' => 'required|string|min:6',
        ]);

        // Check if email already exists as a user with conflicting roles
        $existingUser = User::where('email', $request->email)->first();

        if ($existingUser) {
            // Check for conflicting profiles (admin/resident)
            $hasConflict = Profile::where('user_id', $existingUser->id)
                ->whereIn('role', [ProfileRole::ADMIN, ProfileRole::RESIDENT])
                ->exists();

            if ($hasConflict) {
                return response()->json([
                    'message' => 'Este correo ya tiene una cuenta registrada como administrador o residente.',
                ], 422);
            }

            // Check if already a porter in this condominium
            $existingPorter = Profile::where('user_id', $existingUser->id)
                ->where('condominium_id', $condoId)
                ->where('role', ProfileRole::GUARD)
                ->exists();

            if ($existingPorter) {
                return response()->json([
                    'message' => 'Este correo ya está registrado como portero en este condominio.',
                ], 422);
            }

            // Update the existing user's password (admin is resetting it)
            $existingUser->update([
                'name' => $request->name,
                'password' => Hash::make($request->password),
            ]);
            $user = $existingUser;
        } else {
            // Create new user
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
            ]);
        }

        // Create guard profile
        $profile = Profile::create([
            'user_id' => $user->id,
            'condominium_id' => $condoId,
            'role' => ProfileRole::GUARD,
            'status' => ProfileStatus::ACTIVE,
        ]);

        return response()->json([
            'message' => 'Portero registrado correctamente',
            'data' => [
                'id' => $profile->id,
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'status' => $profile->status->value,
                'created_at' => $profile->created_at,
            ],
        ], 201);
    }

    /**
     * Update an existing porter's details.
     */
    public function update(Request $request, $id)
    {
        $condoId = $this->getCondominiumId($request);

        $profile = Profile::where('id', $id)
            ->where('condominium_id', $condoId)
            ->where('role', ProfileRole::GUARD)
            ->with('user')
            ->firstOrFail();

        $request->validate([
            'name' => 'required|string|max:255',
            'password' => 'nullable|string|min:6',
        ]);

        $profile->user->update([
            'name' => $request->name,
        ]);

        if ($request->filled('password')) {
            $profile->user->update([
                'password' => Hash::make($request->password),
            ]);
        }

        return response()->json([
            'message' => 'Portero actualizado correctamente',
            'data' => [
                'id' => $profile->id,
                'user_id' => $profile->user_id,
                'name' => $profile->user->name,
                'email' => $profile->user->email,
                'status' => $profile->status->value,
                'created_at' => $profile->created_at,
            ],
        ]);
    }

    /**
     * Delete a porter (soft-deletes the profile, keeps the user).
     */
    public function destroy(Request $request, $id)
    {
        $condoId = $this->getCondominiumId($request);

        $profile = Profile::where('id', $id)
            ->where('condominium_id', $condoId)
            ->where('role', ProfileRole::GUARD)
            ->firstOrFail();

        $profile->delete();

        return response()->json(['message' => 'Portero eliminado correctamente']);
    }
}
