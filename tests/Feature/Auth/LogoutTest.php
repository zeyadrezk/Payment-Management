<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('can logout with valid token', function (): void {
    $user = User::factory()->create();
    $token = auth()->login($user);

    $response = $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson('/api/v1/logout');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'success',
            'message',
        ])
        ->assertJson([
            'success' => true,
        ]);
});

it('cannot logout without token', function (): void {
    $response = $this->postJson('/api/v1/logout');

    $response->assertStatus(401)
        ->assertJson([
            'message' => 'Unauthenticated.',
        ]);
});

it('cannot logout with invalid token', function (): void {
    $response = $this->withHeader('Authorization', 'Bearer invalid-token')
        ->postJson('/api/v1/logout');

    $response->assertStatus(401);
});
