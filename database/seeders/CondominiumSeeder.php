<?php

namespace Database\Seeders;

use App\Models\Condominium;
use App\Enums\PlanType;
use Illuminate\Database\Seeder;

class CondominiumSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $condo1 = Condominium::create([
            'name' => 'Torres del Sol',
            'address' => 'Av. Principal 123, Ciudad del Este',
            'email' => 'adm@torresdelsol.com',
            'phone' => '+584121234567',
            'plan_type' => PlanType::PRO,
            'is_active' => true,
        ]);

        // Crear Unidades para Torres del Sol
        for ($i = 1; $i <= 5; $i++) {
            \App\Models\Unit::create([
                'condominium_id' => $condo1->id,
                'name' => "Apartamento 10$i",
                'floor' => '1',
                'type' => \App\Enums\UnitType::APARTMENT,
            ]);
        }

        $condo2 = Condominium::create([
            'name' => 'Residencial Los Olivos',
            'address' => 'Calle 5 #456, Urbanización Norte',
            'email' => 'gerencia@losolivos.com',
            'phone' => '+584249876543',
            'plan_type' => PlanType::FREE,
            'is_active' => true,
        ]);

        // Crear Unidades para Los Olivos
        for ($i = 1; $i <= 3; $i++) {
            \App\Models\Unit::create([
                'condominium_id' => $condo2->id,
                'name' => "Casa $i",
                'floor' => '1',
                'type' => \App\Enums\UnitType::HOUSE,
            ]);
        }
        
     $condo3=   Condominium::create([
            'name' => 'Edificio Horizonte',
            'address' => 'Avenida Central 789',
            'email' => 'info@horizonte.com',
            'phone' => '+582125550000',
            'plan_type' => PlanType::PRO,
            'is_active' => true,
        ]);

           // Crear Unidades para Los Olivos
        for ($i = 1; $i <= 3; $i++) {
            \App\Models\Unit::create([
                'condominium_id' => $condo3->id,
                'name' => "Apartamento 20$i",
                'floor' => '1',
                'type' => \App\Enums\UnitType::APARTMENT,
            ]);
        }
    }
}
