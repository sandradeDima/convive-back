<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Condominium;
use App\Services\AdminAssignmentService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ManagerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $assignmentService = app(AdminAssignmentService::class);

        // Create a manager and assign to first condominium
        $condo1 = Condominium::where('name', 'Torres del Sol')->first();
        
        if ($condo1) {
            // Manager 1: Assigned to Torres del Sol
            $assignmentService->assign(
                'gestor1@condolink.com',
                $condo1->id,
                'Juan Pérez'
            );
        }

        // Create a manager assigned to multiple condominiums
        $condo2 = Condominium::where('name', 'Residencial Los Olivos')->first();
        
        if ($condo2) {
            // Manager 2: Assigned to Los Olivos
            $assignmentService->assign(
                'gestor2@condolink.com',
                $condo2->id,
                'María González'
            );
        }

        // Create a manager without assignments (pending)
        User::create([
            'name' => 'Carlos Rodríguez',
            'email' => 'gestor3@condolink.com',
            'password' => Hash::make('temp123'),
            'must_change_password' => true,
            'is_manager' => true,
        ]);

        $this->command->info('Managers created successfully!');
    }
}
