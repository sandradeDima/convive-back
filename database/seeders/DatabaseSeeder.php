<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::create([
            'name' => 'Admin Condolink',
            'email' => 'admin@condolink.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'must_change_password' => false,
            'is_platform_admin' => true,
        ]);

        // Seed test data
        $this->call([
            CondominiumSeeder::class,
            ManagerSeeder::class,
        ]);

        // Install Passport keys and create personal access client
        Artisan::call('passport:keys --force');
        Artisan::call('passport:client --personal --name="CondoLink Personal Access Client" --provider=users --no-interaction');
        
        $this->command->info('Passport configured successfully!');
    }
}
