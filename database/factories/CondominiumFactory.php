<?php

namespace Database\Factories;

use App\Models\Condominium;
use App\Enums\PlanType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Condominium>
 */
class CondominiumFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company() . ' Residence',
            'address' => fake()->address(),
            'plan_type' => fake()->randomElement(PlanType::cases()),
            'active' => true,
            'logo_url' => null,
        ];
    }
}
