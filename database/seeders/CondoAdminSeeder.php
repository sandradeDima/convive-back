<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Condominium;
use App\Models\Profile;
use App\Enums\ProfileRole;
use App\Enums\ProfileStatus;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CondoAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Super Admin Fijo
        $superAdmin = User::updateOrCreate(
            ['email' => 'admin@condolink.com'],
            [
                'name' => 'Super Administrador',
                'password' => Hash::make('password'),
            ]
        );

        // Asignar a todos los condominios existentes como admin
        $condos = Condominium::all();
        foreach ($condos as $condo) {
            Profile::updateOrCreate(
                [
                    'user_id' => $superAdmin->id,
                    'condominium_id' => $condo->id,
                ],
                [
                    'role' => ProfileRole::ADMIN,
                    'status' => ProfileStatus::ACTIVE,
                ]
            );
        }

        // 2. Administradores Aleatorios (5)
        $names = ['Carlos Pérez', 'María Rodríguez', 'Juan García', 'Ana Martínez', 'Pedro Sánchez'];
        
        foreach ($names as $index => $name) {
            $user = User::create([
                'name' => $name,
                'email' => "admin{$index}@example.com",
                'password' => Hash::make('password'),
            ]);

            // Asignar a 1-2 condominios aleatorios
            $assignedCondos = $condos->random(min(2, $condos->count()));
            foreach ($assignedCondos as $condo) {
                Profile::create([
                    'user_id' => $user->id,
                    'condominium_id' => $condo->id,
                    'role' => ProfileRole::ADMIN,
                    'status' => ProfileStatus::ACTIVE,
                ]);
            }
        }
    }
}
