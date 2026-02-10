<?php

namespace App\Http\Controllers\Api;

use App\Enums\PetType;
use App\Enums\ProfileRole;
use App\Enums\ProfileStatus;
use App\Enums\UnitStatus;
use App\Models\Pet;
use App\Models\Profile;
use App\Models\Unit;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UnitController
{
    /**
     * Display a listing of units for the current condominium.
     * Includes main resident for each unit.
     */
    public function index(Request $request)
    {
        // Get the authenticated user
        $user = $request->user();
        
        // Get condominium_id from request or user's first profile
        $condominiumId = $request->input('condominium_id') 
            ?? $user->profiles()->first()?->condominium_id;

        if (!$condominiumId) {
            return response()->json([
                'message' => 'No condominium context found'
            ], 400);
        }

        // Retrieve all units for the condominium
        $units = Unit::where('condominium_id', $condominiumId)
            ->with([
                'profiles' => function ($query) {
                    // Get residents (owners and tenants)
                    $query->where('role', ProfileRole::RESIDENT)
                          ->whereIn('occupant_type', ['owner', 'tenant'])
                          ->orderByRaw("FIELD(occupant_type, 'owner', 'tenant')");
                },
                'profiles.user'
            ])
            ->orderBy('name')
            ->get();

        // Transform to include mainResident and residents list
        $units = $units->map(function ($unit) {
            // Get main resident (first profile - owner has priority)
            $mainProfile = $unit->profiles->first();
            $unit->main_resident = $mainProfile ? [
                'id' => $mainProfile->user->id,
                'name' => $mainProfile->user->name,
                'email' => $mainProfile->user->email,
                'phone' => $mainProfile->phone ?? null,
                'is_primary' => true,
                'owner_type' => $mainProfile->occupant_type,
            ] : null;
            
            // Map all profiles to residents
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
            
            unset($unit->profiles); // Remove profiles from response
            return $unit;
        });

        return response()->json([
            'message' => 'Units retrieved successfully',
            'data' => $units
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
            $rules['occupant_type'] = ['required', 'in:owner,tenant'];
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

                // TODO: Send invitation email if new user
                // if ($isNewUser) {
                //     Mail::to($user->email)->queue(new ResidentInvitationMail($user, $tempPassword, $condominium));
                // }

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
            'email' => ['required', 'email', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'occupant_type' => ['required', 'in:owner,tenant'],
        ]);

        return DB::transaction(function () use ($validated, $unit) {
            // Find or create user
            $user = User::where('email', $validated['email'])->first();
            $isNewUser = false;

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
            ]);

            // TODO: Send invitation email if new user

            return response()->json([
                'message' => 'Resident added successfully',
                'resident' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'occupant_type' => $profile->occupant_type,
                    'is_new_user' => $isNewUser,
                ]
            ], 201);
        });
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
            'occupant_type' => ['sometimes', 'in:owner,tenant'],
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

    /**
     * Set a resident as the primary resident for a unit.
     */
    public function setPrimaryResident(Request $request, $unitId, $residentId)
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

        return DB::transaction(function () use ($unit, $profile) {
            // Remove primary status from all residents in this unit
            Profile::where('unit_id', $unit->id)
                ->where('role', ProfileRole::RESIDENT)
                ->update(['is_primary' => false]);

            // Set this resident as primary
            $profile->is_primary = true;
            $profile->save();

            return response()->json([
                'message' => 'Primary resident set successfully',
                'resident' => [
                    'id' => $profile->id,
                    'name' => $profile->user->name,
                    'is_primary' => $profile->is_primary,
                ]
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
            'brand' => ['required', 'string', 'max:255'],
            'model' => ['required', 'string', 'max:255'],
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
