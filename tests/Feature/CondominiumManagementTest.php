<?php

use App\Models\User;
use App\Models\Condominium;
use App\Enums\PlanType;

test('condominiums page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get('/condominiums');

    $response->assertStatus(200);
});

test('can create a condominium', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->post('/condominiums', [
            'name' => 'Test Condominium',
            'address' => 'Test Address 123',
            'plan_type' => PlanType::PRO->value,
            'active' => true,
        ]);

    $response->assertRedirect('/condominiums');
    $this->assertDatabaseHas('condominiums', [
        'name' => 'Test Condominium',
        'address' => 'Test Address 123',
        'plan_type' => PlanType::PRO->value,
    ]);
});
