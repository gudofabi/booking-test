<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

it('registers a customer and returns a token', function () {
    $response = $this->postJson('/api/register', [
        'name' => 'John Customer',
        'email' => 'john@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => 'admin',
    ]);

    $response
        ->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.user.email', 'john@example.com')
        ->assertJsonPath('data.user.role', 'customer');

    expect(User::query()->where('email', 'john@example.com')->first()?->role)
        ->toBe(UserRole::CUSTOMER);
});

it('logs in and returns a bearer token', function () {
    $user = User::factory()->create([
        'email' => 'login@example.com',
        'password' => 'password',
        'role' => UserRole::CUSTOMER,
    ]);

    $response = $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonStructure(['data' => ['token', 'user']]);
});

it('returns me and allows logout for authenticated user', function () {
    $user = User::factory()->customer()->create();
    Sanctum::actingAs($user);

    $this->getJson('/api/me')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.id', $user->id);

    $this->postJson('/api/logout')
        ->assertOk()
        ->assertJsonPath('success', true);
});

