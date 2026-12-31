<?php

use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('allows an active user to log in and receive a bearer token', function (): void {
    $cashier = User::factory()->cashier()->withPin('3333')->create([
        'email' => 'cashier@coffee.test',
        'password' => 'secret123',
    ]);

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => 'cashier@coffee.test',
        'password' => 'secret123',
        'device_name' => 'pos-counter-1',
    ]);

    $response
        ->assertOk()
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('user.id', $cashier->id)
        ->assertJsonPath('user.role', 'cashier')
        ->assertJsonPath('user.has_pin', true)
        ->assertJsonMissingPath('user.password')
        ->assertJsonMissingPath('user.pin_code');

    expect($response->json('token'))->toBeString()->not->toBeEmpty();
});

it('rejects login with invalid credentials', function (): void {
    User::factory()->cashier()->create([
        'email' => 'cashier@coffee.test',
        'password' => 'secret123',
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'cashier@coffee.test',
        'password' => 'wrong-password',
    ])->assertUnauthorized();

    $this->postJson('/api/v1/auth/login', [
        'email' => 'nobody@coffee.test',
        'password' => 'secret123',
    ])->assertUnauthorized();
});

it('rejects login for an inactive user', function (): void {
    User::factory()->cashier()->inactive()->create([
        'email' => 'inactive@coffee.test',
        'password' => 'secret123',
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'inactive@coffee.test',
        'password' => 'secret123',
    ])
        ->assertForbidden()
        ->assertJsonPath('message', 'Your account has been deactivated.');
});

it('returns the authenticated user profile on /me', function (): void {
    $barista = User::factory()->barista()->create();
    $token = $barista->createToken('barista-kds')->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.id', $barista->id)
        ->assertJsonPath('data.role', 'barista')
        ->assertJsonPath('data.is_active', true);
});

it('rejects unauthenticated requests to /me', function (): void {
    $this->getJson('/api/v1/auth/me')->assertUnauthorized();
});

it('blocks a deactivated user who still holds a valid token', function (): void {
    $cashier = User::factory()->cashier()->create();
    $token = $cashier->createToken('pos-counter-1')->plainTextToken;

    $cashier->update(['is_active' => false]);

    $this->withToken($token)
        ->getJson('/api/v1/auth/me')
        ->assertForbidden()
        ->assertJsonPath('message', 'Your account has been deactivated.');
});

it('revokes only the current token on logout', function (): void {
    $cashier = User::factory()->cashier()->create();
    $tokenOne = $cashier->createToken('pos-counter-1')->plainTextToken;
    $cashier->createToken('pos-counter-2');

    $this->assertDatabaseCount('personal_access_tokens', 2);

    $this->withToken($tokenOne)
        ->postJson('/api/v1/auth/logout')
        ->assertOk()
        ->assertJsonPath('message', 'Logged out successfully.');

    $this->assertDatabaseCount('personal_access_tokens', 1);
});

it('verifies an active manager or admin PIN for POS overrides', function (): void {
    $cashier = User::factory()->cashier()->create();
    $manager = User::factory()->manager()->withPin('2222')->create();

    Sanctum::actingAs($cashier);

    $this->postJson('/api/v1/auth/verify-pin', [
        'pin_code' => '2222',
    ])
        ->assertOk()
        ->assertJsonPath('verified', true)
        ->assertJsonPath('approver.id', $manager->id)
        ->assertJsonPath('approver.role', 'manager');
});

it('rejects cashier PIN, inactive manager PIN, and wrong PIN on verify-pin', function (): void {
    $cashier = User::factory()->cashier()->withPin('3333')->create();
    User::factory()->manager()->inactive()->withPin('9999')->create();
    User::factory()->manager()->withPin('2222')->create();

    Sanctum::actingAs($cashier);

    $this->postJson('/api/v1/auth/verify-pin', ['pin_code' => '3333'])->assertForbidden();
    $this->postJson('/api/v1/auth/verify-pin', ['pin_code' => '9999'])->assertForbidden();
    $this->postJson('/api/v1/auth/verify-pin', ['pin_code' => '0000'])->assertForbidden();
});
