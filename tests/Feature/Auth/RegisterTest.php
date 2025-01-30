<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('can create an account', function (): void {
    $userData = [
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'password' => 'Password@12',
        'password_confirmation' => 'Password@12',
    ];

    $response = $this->postJson('/api/v1/register', $userData);

    $response->assertStatus(200)
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'token',
                'user' => [
                    'id',
                    'name',
                    'email',
                ],
            ],
        ]);

    $this->assertDatabaseHas('users', [
        'name' => $userData['name'],
        'email' => $userData['email'],
    ]);

    expect(User::count())->toBe(1)
        ->and($response->json('data.token'))->toBeString()->not->toBeEmpty()
        ->and($response->json('data.user.name'))->toBe('John Doe')
        ->and($response->json('data.user.email'))->toBe('john@example.com');

    $token = $response->json('data.token');

    $responseMe = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/me');

    $responseMe->assertStatus(200);

});

it('requires a name to register', function (): void {
    $response = $this->postJson('/api/v1/register', [
        'email' => 'john@example.com',
        'password' => 'Password@12',
        'password_confirmation' => 'Password@12',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['name']);
});

it('requires a valid email to register', function (): void {
    $response = $this->postJson('/api/v1/register', [
        'name' => 'John Doe',
        'email' => 'invalid-email',
        'password' => 'Password@12',
        'password_confirmation' => 'Password@12',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['email']);
});

it('requires a unique email', function (): void {
    User::factory()->create(['email' => 'existing@example.com']);

    $response = $this->postJson('/api/v1/register', [
        'name' => 'John Doe',
        'email' => 'existing@example.com',
        'password' => 'Password@12',
        'password_confirmation' => 'Password@12',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['email']);
});

it('requires password to meet complexity requirements', function (string $password): void {
    $response = $this->postJson('/api/v1/register', [
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'password' => $password,
        'password_confirmation' => $password,
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['password']);
})->with([
    'too short' => 'Pass1!',
    'no uppercase' => 'password@12',
    'no lowercase' => 'PASSWORD@12',
    'no numbers' => 'Password@@@',
    'no symbols' => 'Password123',
]);

it('hashes the password before storing', function (): void {
    $password = 'Password@12';

    $this->postJson('/api/v1/register', [
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'password' => $password,
        'password_confirmation' => $password,
    ]);

    $user = User::first();

    expect($user->password)->not->toBe($password)
        ->and(password_verify($password, (string) $user->password))->toBeTrue();
});
