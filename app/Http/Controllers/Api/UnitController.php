<?php

namespace App\Http\Controllers\Api;

use App\Enums\PetType;
use App\Enums\ProfileRole;
use App\Enums\ProfileStatus;
use App\Enums\UnitStatus;
use App\Http\Controllers\Api\Traits\ResolvesCondominium;
use App\Models\Pet;
use App\Models\Profile;
use App\Models\Unit;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UnitController
{
    use ResolvesCondominium;

    /**
     * Display a listing of units for the current condominium.
     * Includes main resident for each unit.
     */
    public function index(Request $request)
    {
        $condominiumId = $this->getCondominiumId($request);

        if (!$condominiumId) {
            return response()->json(['message' => 'No condominium context found'], 400);
        }

        $perPage = (int) $request->input('per_page', 15);
        $search = $request->input('search', '');
        $page = (int) $request->input('page', 1);

        $query = Unit::where('condominium_id', $condominiumId)
            ->with([
                'profiles' => function ($q) {
                    $q->where('role', ProfileRole::RESIDENT)
                        ->whereIn('occupant_type', ['owner', 'tenant', 'family'])
                        ->orderByRaw("FIELD(occupant_type, 'owner', 'tenant', 'family')");
                },
                'profiles.user',
            ])
            ->orderBy('name');

        // Apply search filter on unit name or main resident name/email
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhereHas('profiles.user', function ($q2) use ($search) {
                        $q2->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        $paginated = $query->paginate($perPage, ['*'], 'page', $page);

        $items = collect($paginated->items())->map(function ($unit) {
            $mainProfile = $unit->profiles->first();
            $unit->main_resident = $mainProfile ? [
                'id' => $mainProfile->user->id,
                'name' => $mainProfile->user->name,
                'email' => $mainProfile->user->email,
                'phone' => $mainProfile->phone ?? null,
                'is_primary' => true,
                'owner_type' => $mainProfile->occupant_type,
            ] : null;

            $unit->residents = $unit->profiles->map(function ($profile) {
                return [
                    'id' => $profile->id,
                    'name' => $profile->user->name,
                    'email' => $profile->user->email,
                    'phone' => $profile->phone ?? null,
                    'is_primary' => $profile->occupant_type === 'owner',
                    'owner_type' => $profile->occupant_type,
                ];
            });

            unset($unit->profiles);
            return $unit;
        });

        return response()->json([
            'message' => 'Units retrieved successfully',
            'data' => $items,
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ],
        ]);
    }




    /**
     * Display the specified unit with all relationships.
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();

        $unit = Unit::with([
            'condominium',
            'profiles.user',
            'pets',
            'vehicles'
        ])->find($id);

        if (!$unit) {
            return response()->json([
                'message' => 'Unit not found'
            ], 404);
        }

        // Verify user has access to this condominium
        if (!$user->hasAccessTo($unit->condominium)) {
            return response()->json([
                'message' => 'Unauthorized'
            ], 403);
        }

        // Transform profiles to residents
        $unit->residents = $unit->profiles->map(function ($profile) {
            return [
                'id' => $profile->id, // Profile ID, not user ID
                'name' => $profile->user->name,
                'email' => $profile->user->email,
                'phone' => $profile->phone ?? null,
                'is_primary' => $profile->is_primary ?? false,
                'owner_type' => $profile->occupant_type,
                'occupant_type' => $profile->occupant_type,
                'role' => $profile->role,
                'status' => $profile->status,
                'user_id' => $profile->user_id,
            ];
        });
        unset($unit->profiles);

        return response()->json([
            'message' => 'Unit retrieved successfully',
            'data' => $unit
        ]);
    }

    /**
     * Store a newly created unit with optional resident assignment.
     */
    public function store(Request $request)
    {
        // Base validation rules
        $rules = [
            'condominium_id' => ['required', 'exists:condominiums,id'],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('units')->where(function ($query) use ($request) {
                    return $query->where('condominium_id', $request->condominium_id);
                })
            ],
            'floor' => ['nullable', 'string', 'max:50'],
            'type' => ['nullable', 'in:apartment,house'],
            'status' => ['required', Rule::enum(UnitStatus::class)],
            'intercom' => ['nullable', 'string', 'max:255'],
            'storage_unit' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ];

        // Conditional validation: if status is 'occupied', require resident details
        if ($request->status === 'occupied') {
            $rules['resident_email'] = ['required', 'email', 'max:255'];
            $rules['resident_name'] = ['required', 'string', 'max:255'];
            $rules['occupant_type'] = ['required', 'in:owner,tenant,family'];
        }

        $validated = $request->validate($rules);

        return DB::transaction(function () use ($validated) {
            // Create the unit
            $unit = Unit::create([
                'condominium_id' => $validated['condominium_id'],
                'name' => $validated['name'],
                'floor' => $validated['floor'] ?? null,
                'type' => $validated['type'] ?? 'apartment',
                'status' => $validated['status'],
                'intercom' => $validated['intercom'] ?? null,
                'storage_unit' => $validated['storage_unit'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            $resident = null;

            // If the unit is occupied, create/link the resident
            if ($validated['status'] === 'occupied') {
                // Find or create user
                $user = User::where('email', $validated['resident_email'])->first();
                $isNewUser = false;

                // Check for role conflict: admin/manager cannot be resident
                if ($user) {
                    $isAdminOrManager = $user->is_manager || Profile::where('user_id', $user->id)
                        ->where('role', ProfileRole::ADMIN)
                        ->exists();

                    if ($isAdminOrManager) {
                        return response()->json([
                            'message' => 'Este correo ya tiene una cuenta como administrador/gestor en la plataforma. No se puede registrar como residente.',
                        ], 422);
                    }
                }

                if (!$user) {
                    $isNewUser = true;
                    $tempPassword = Str::random(12);
                    $user = User::create([
                        'name' => $validated['resident_name'],
                        'email' => $validated['resident_email'],
                        'password' => Hash::make($tempPassword),
                        'must_change_password' => true,
                        'is_manager' => false,
                    ]);
                }

                // Create profile linking user to unit and condominium
                Profile::create([
                    'user_id' => $user->id,
                    'condominium_id' => $validated['condominium_id'],
                    'unit_id' => $unit->id,
                    'role' => ProfileRole::RESIDENT,
                    'status' => ProfileStatus::ACTIVE,
                    'occupant_type' => $validated['occupant_type'],
                ]);

                // Send invitation email if new user
                if ($isNewUser && isset($tempPassword)) {
                    $condominium = $unit->condominium;
                    Mail::to($user->email)->queue(
                        new \App\Mail\ResidentInvitationMail($user, $tempPassword, $condominium, $unit)
                    );
                }

                $resident = $user->load('profiles');
            }

            return response()->json([
                'message' => 'Unit created successfully',
                'unit' => $unit->load(['condominium', 'profiles.user']),
                'resident' => $resident,
            ], 201);
        });
    }

    /**
     * Add a resident to an existing unit.
     */
    public function addResident(Request $request, $unitId)
    {

        $unit = Unit::with('condominium')->find($unitId);

        if (!$unit) {
            return response()->json([
                'message' => 'Unit not found'
            ], 404);
        }

        // Verify user has access
        $authUser = $request->user();
        if (!$authUser->hasAccessTo($unit->condominium)) {
            return response()->json([
                'message' => 'Unauthorized'
            ], 403);
        }


        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'occupant_type' => ['required', 'in:owner,tenant,family'],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);




        try {
            return DB::transaction(function () use ($validated, $unit) {
                // Find or create user
                $user = User::where('email', $validated['email'])->first();
                $isNewUser = false;

                // Check for role conflict: admin/manager/guard cannot be resident
                if ($user) {
                    $isAdminOrManager = $user->is_manager || Profile::where('user_id', $user->id)
                        ->where('role', ProfileRole::ADMIN)
                        ->exists();

                    if ($isAdminOrManager) {
                        return response()->json([
                            'message' => 'Este correo ya tiene una cuenta como administrador/gestor en la plataforma. No se puede registrar como residente.',
                        ], 422);
                    }

                    $isGuard = Profile::where('user_id', $user->id)
                        ->where('role', ProfileRole::GUARD)
                        ->exists();

                    if ($isGuard) {
                        return response()->json([
                            'message' => 'Este correo ya tiene una cuenta como portero en la plataforma. No se puede registrar como residente.',
                        ], 422);
                    }
                }

                if (!$user) {
                    $isNewUser = true;
                    $tempPassword = Str::random(12);
                    $user = User::create([
                        'name' => $validated['name'],
                        'email' => $validated['email'],
                        'password' => Hash::make($tempPassword),
                        'must_change_password' => true,
                        'is_manager' => false,
                    ]);
                }





                $existsInSameCondo = Profile::where('user_id', $user->id)
                    ->where('condominium_id', $unit->condominium_id)
                    ->exists();

                if ($existsInSameCondo) {
                    return response()->json([
                        'message' => 'Este usuario ya pertenece a este condominio.'
                    ], 422);
                }

                // Check if user is already assigned to this unit
                $existingProfile = Profile::where('user_id', $user->id)
                    ->where('unit_id', $unit->id)
                    ->first();

                if ($existingProfile) {
                    return response()->json([
                        'message' => 'User is already assigned to this unit'
                    ], 422);
                }

                // Create profile linking user to unit
                $profile = Profile::create([
                    'user_id' => $user->id,
                    'condominium_id' => $unit->condominium_id,
                    'unit_id' => $unit->id,
                    'role' => ProfileRole::RESIDENT,
                    'status' => ProfileStatus::ACTIVE,
                    'occupant_type' => $validated['occupant_type'],
                    'phone' => $validated['phone'] ?? null,
                ]);

                // Send invitation email if new user
                if ($isNewUser && isset($tempPassword)) {
                    Mail::to($user->email)->queue(
                        new \App\Mail\ResidentInvitationMail($user, $tempPassword, $unit->condominium, $unit)
                    );
                }

                return response()->json([
                    'message' => 'Resident added successfully',
                    'resident' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'occupant_type' => $profile->occupant_type,
                        'is_new_user' => $isNewUser,
                        'invitation_sent' => $isNewUser,
                    ]
                ], 201);
            });
        } catch (\Exception $e) {



            return response()->json([
                'message' => 'Ocurrió un error al registrar el residente',
                'error' => $e->getMessage()
            ], 500);
        }


    }

    /**
     * Update a resident of a unit.
     */
    public function updateResident(Request $request, $unitId, $residentId)
    {
        $unit = Unit::find($unitId);

        if (!$unit) {
            return response()->json([
                'message' => 'Unit not found'
            ], 404);
        }

        // Verify user has access
        $authUser = $request->user();
        if (!$authUser->hasAccessTo($unit->condominium)) {
            return response()->json([
                'message' => 'Unauthorized'
            ], 403);
        }

        // Find the profile (resident)
        $profile = Profile::where('unit_id', $unitId)
            ->where('id', $residentId)
            ->where('role', ProfileRole::RESIDENT)
            ->first();

        if (!$profile) {
            return response()->json([
                'message' => 'Resident not found'
            ], 404);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'occupant_type' => ['sometimes', 'in:owner,tenant,family'],
        ]);

        return DB::transaction(function () use ($validated, $profile) {
            $user = $profile->user;

            // Update user info if provided
            if (isset($validated['name'])) {
                $user->name = $validated['name'];
            }
            if (isset($validated['email'])) {
                // Check if email is already in use by another user
                $existingUser = User::where('email', $validated['email'])
                    ->where('id', '!=', $user->id)
                    ->first();
                if ($existingUser) {
                    return response()->json([
                        'message' => 'Email already in use'
                    ], 422);
                }
                $user->email = $validated['email'];
            }
            $user->save();

            // Update profile info if provided
            if (isset($validated['phone'])) {
                $profile->phone = $validated['phone'];
            }
            if (isset($validated['occupant_type'])) {
                $profile->occupant_type = $validated['occupant_type'];
            }
            $profile->save();

            return response()->json([
                'message' => 'Resident updated successfully',
                'resident' => [
                    'id' => $profile->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $profile->phone,
                    'occupant_type' => $profile->occupant_type,
                ]
            ], 200);
        });
    }

    public function removeResident(Request $request, $unitId, $userId)
    {
        // 1. Buscar la unidad y cargar el condominio para validar acceso
        $unit = Unit::with('condominium')->find($unitId);

        if (!$unit) {
            return response()->json(['message' => 'La unidad no existe'], 404);
        }

        // 2. Verificar que el usuario autenticado tiene permisos sobre este condominio
        $authUser = $request->user();
        if (!$authUser->hasAccessTo($unit->condominium)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $profile = Profile::where('unit_id', $unitId)
            ->where('user_id', $userId)
            ->where('role', ProfileRole::RESIDENT)
            ->first();

        if (!$profile) {
            return response()->json([
                'message' => 'El residente no existe en esta unidad'
            ], 404);
        }

        return DB::transaction(function () use ($profile, $userId) {
            $profile->delete();

            return response()->json([
                'message' => 'El residente fue eliminado exitosamente de esta unidad'
            ], 200);
        });
    }
    public function remove_pet(Request $request, $unitId, $petId)
    {
        // 1. Buscar la unidad y cargar el condominio para validar acceso
        $unit = Unit::with('condominium')->find($unitId);

        if (!$unit) {
            return response()->json(['message' => 'La unidad no existe'], 404);
        }

        // 2. Verificar que el usuario autenticado tiene permisos sobre este condominio
        $authUser = $request->user();
        if (!$authUser->hasAccessTo($unit->condominium)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $pet = Pet::where('unit_id', $unitId)
            ->where('id', $petId)
            ->whereNull('deleted_at')
            ->first();

        if (!$pet) {
            return response()->json([
                'message' => 'La mascota no existe en esta unidad'
            ], 404);
        }

        return DB::transaction(function () use ($pet) {
            $pet->delete();

            return response()->json([
                'message' => 'La mascota fue eliminada exitosamente de esta unidad'
            ], 200);
        });
    }
    public function remove_vehicle(Request $request, $unitId, $vehicleId)
    {
        // 1. Buscar la unidad y cargar el condominio para validar acceso
        $unit = Unit::with('condominium')->find($unitId);

        if (!$unit) {
            return response()->json(['message' => 'La unidad no existe'], 404);
        }

        // 2. Verificar que el usuario autenticado tiene permisos sobre este condominio
        $authUser = $request->user();
        if (!$authUser->hasAccessTo($unit->condominium)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $vehicle = Vehicle::where('unit_id', $unitId)
            ->where('id', $vehicleId)
            ->whereNull('deleted_at')
            ->first();

        if (!$vehicle) {
            return response()->json([
                'message' => 'El vehículo no existe en esta unidad'
            ], 404);
        }

        return DB::transaction(function () use ($vehicle) {
            $vehicle->delete();

            return response()->json([
                'message' => 'El vehículo fue eliminado exitosamente de esta unidad'
            ], 200);
        });
    }

    /**
     * Set a resident as the primary resident for a unit.
     * - Revokes access from the previous primary resident.
     * - Sends invitation email to the new primary if they haven't activated yet.
     */
    public function setPrimaryResident(Request $request, $unitId, $residentId)
    {
        $unit = Unit::with('condominium')->find($unitId);

        if (!$unit) {
            return response()->json([
                'message' => 'Unit not found'
            ], 404);
        }

        // Verify user has access
        $authUser = $request->user();
        if (!$authUser->hasAccessTo($unit->condominium)) {
            return response()->json([
                'message' => 'Unauthorized'
            ], 403);
        }

        // Find the profile (resident) to set as primary
        $profile = Profile::where('unit_id', $unitId)
            ->where('id', $residentId)
            ->where('role', ProfileRole::RESIDENT)
            ->first();

        if (!$profile) {
            return response()->json([
                'message' => 'Resident not found'
            ], 404);
        }

        return DB::transaction(function () use ($unit, $profile) {
            // 1) Find the OLD primary and revoke their access
            $oldPrimary = Profile::where('unit_id', $unit->id)
                ->where('role', ProfileRole::RESIDENT)
                ->where('is_primary', true)
                ->where('id', '!=', $profile->id)
                ->first();

            if ($oldPrimary) {
                $oldPrimary->is_primary = false;
                $oldPrimary->status = ProfileStatus::INACTIVE;
                $oldPrimary->save();

                // Revoke all OAuth tokens for the old primary user
                $oldUser = $oldPrimary->user;
                if ($oldUser) {
                    $oldUser->tokens()->delete();
                }
            }

            // 2) Remove primary from ALL residents (safety)
            Profile::where('unit_id', $unit->id)
                ->where('role', ProfileRole::RESIDENT)
                ->where('id', '!=', $profile->id)
                ->update(['is_primary' => false]);

            // 3) Set the new resident as primary and active
            $profile->is_primary = true;
            $profile->status = ProfileStatus::ACTIVE;
            $profile->save();

            // 4) Send invitation if user hasn't activated account yet
            $newUser = $profile->user;
            if ($newUser && $newUser->must_change_password) {
                // Regenerate temp password so we can include it in the email
                $tempPassword = Str::random(8);
                $newUser->password = Hash::make($tempPassword);
                $newUser->save();

                \Illuminate\Support\Facades\Mail::to($newUser->email)->queue(
                    new \App\Mail\ResidentInvitationMail($newUser, $tempPassword, $unit->condominium, $unit)
                );
            }

            return response()->json([
                'message' => 'Primary resident set successfully',
                'resident' => [
                    'id' => $profile->id,
                    'name' => $profile->user->name,
                    'is_primary' => $profile->is_primary,
                ],
                'invitation_sent' => $newUser->must_change_password ?? false,
            ], 200);
        });
    }

    /**
     * Add a pet to a unit.
     */
    public function addPet(Request $request, $unitId)
    {
        $unit = Unit::find($unitId);

        if (!$unit) {
            return response()->json([
                'message' => 'Unit not found'
            ], 404);
        }

        // Verify user has access
        $authUser = $request->user();
        if (!$authUser->hasAccessTo($unit->condominium)) {
            return response()->json([
                'message' => 'Unauthorized'
            ], 403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(PetType::class)],
            'breed' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $pet = $unit->pets()->create($validated);

        return response()->json([
            'message' => 'Pet added successfully',
            'pet' => $pet
        ], 201);
    }

    /**
     * Add a vehicle to a unit.
     */
    public function addVehicle(Request $request, $unitId)
    {
        $unit = Unit::find($unitId);

        if (!$unit) {
            return response()->json([
                'message' => 'Unit not found'
            ], 404);
        }

        // Verify user has access
        $authUser = $request->user();
        if (!$authUser->hasAccessTo($unit->condominium)) {
            return response()->json([
                'message' => 'Unauthorized'
            ], 403);
        }

        $validated = $request->validate([
            'plate' => ['required', 'string', 'max:255', 'unique:vehicles,plate'],
            'brand' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'color' => ['nullable', 'string', 'max:255'],
            'parking_spot' => ['nullable', 'string', 'max:255'],
        ]);

        $vehicle = $unit->vehicles()->create($validated);

        return response()->json([
            'message' => 'Vehicle added successfully',
            'vehicle' => $vehicle
        ], 201);
    }

    /**
     * Update the specified unit.
     */
    public function update(Request $request, $id)
    {
        $unit = Unit::find($id);

        if (!$unit) {
            return response()->json([
                'message' => 'Unit not found'
            ], 404);
        }

        // Verify user has access
        $authUser = $request->user();
        if (!$authUser->hasAccessTo($unit->condominium)) {
            return response()->json([
                'message' => 'Unauthorized'
            ], 403);
        }

        $validated = $request->validate([
            'name' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique('units')->where(function ($query) use ($unit) {
                    return $query->where('condominium_id', $unit->condominium_id);
                })->ignore($unit->id)
            ],
            'floor' => ['nullable', 'string', 'max:50'],
            'type' => ['sometimes', 'in:apartment,house'],
            'status' => ['sometimes', Rule::enum(UnitStatus::class)],
            'intercom' => ['nullable', 'string', 'max:255'],
            'storage_unit' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        $unit->update($validated);

        return response()->json([
            'message' => 'Unit updated successfully',
            'unit' => $unit->load(['profiles.user', 'pets', 'vehicles'])
        ]);
    }

    /**
     * Remove the specified unit.
     */
    public function destroy(Request $request, $id)
    {
        $unit = Unit::find($id);

        if (!$unit) {
            return response()->json([
                'message' => 'Unit not found'
            ], 404);
        }

        // Verify user has access
        $authUser = $request->user();
        if (!$authUser->hasAccessTo($unit->condominium)) {
            return response()->json([
                'message' => 'Unauthorized'
            ], 403);
        }

        $unit->delete();

        return response()->json([
            'message' => 'Unit deleted successfully'
        ]);
    }
}
