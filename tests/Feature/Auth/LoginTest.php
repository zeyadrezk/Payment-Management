<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('can login with valid credentials', function (): void {
    $user = User::factory()->create([
        'email' => 'existing@example.com',
        'name' => 'Test User',
    ]);

    $response = $this->postJson('/api/v1/login', [
        'email' => $user['email'],
        'password' => 'password',
    ]);

    $response->assertStatus(200)
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'token',
                'user' => ['id', 'name', 'email'],
            ],
        ])
        ->assertJson([
            'success' => true,
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ],
            ],
        ]);

});

it('cannot login with wrong password', function (): void {
    User::factory()->create(['email' => 'existing@example.com']);

    $response = $this->postJson('/api/v1/login', [
        'email' => 'existing@example.com',
        'password' => 'wrong-password',
    ]);

    $response->assertStatus(422)
        ->assertJson([
            'success' => false,
        ]);
});

it('cannot login with non-existent email', function (): void {
    $response = $this->postJson('/api/v1/login', [
        'email' => 'nonexistent@example.com',
        'password' => 'password',
    ]);

    $response->assertStatus(422);
});

it('cannot login with invalid email format', function (): void {
    $response = $this->postJson('/api/v1/login', [
        'email' => 'invalid-email',
        'password' => 'password',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['email']);
});
