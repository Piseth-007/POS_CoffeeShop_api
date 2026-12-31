<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

it('forbids non-admin roles from accessing user management', function (UserRole $role): void {
    $user = User::factory()->withRole($role)->create();
    Sanctum::actingAs($user);

    $this->getJson('/api/v1/users')->assertForbidden();
})->with([
    UserRole::Manager,
    UserRole::Cashier,
    UserRole::Barista,
]);

it('allows an admin to list and filter staff users', function (): void {
    $admin = User::factory()->admin()->create();
    User::factory()->barista()->create(['is_active' => true]);
    User::factory()->barista()->inactive()->create();
    User::factory()->cashier()->create();

    Sanctum::actingAs($admin);

    $this->getJson('/api/v1/users')
        ->assertOk()
        ->assertJsonCount(4, 'data');

    $this->getJson('/api/v1/users?role=barista&is_active=1')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.role', 'barista')
        ->assertJsonPath('data.0.is_active', true);
});

it('allows an admin to create a staff user with hashed password and PIN', function (): void {
    $admin = User::factory()->admin()->create();
    Sanctum::actingAs($admin);

    $response = $this->postJson('/api/v1/users', [
        'name' => 'New Barista',
        'email' => 'new.barista@coffee.test',
        'password' => 'secret123',
        'role' => 'barista',
        'pin_code' => '4567',
        'is_active' => true,
    ]);

    $response
        ->assertCreated()
        ->assertJsonPath('data.name', 'New Barista')
        ->assertJsonPath('data.email', 'new.barista@coffee.test')
        ->assertJsonPath('data.role', 'barista')
        ->assertJsonPath('data.has_pin', true);

    $created = User::query()->where('email', 'new.barista@coffee.test')->firstOrFail();

    expect(Hash::check('secret123', $created->password))->toBeTrue();
    expect($created->pin_code)->not->toBeNull();
    expect(Hash::check('4567', (string) $created->pin_code))->toBeTrue();
});

it('allows an admin to view a single staff user', function (): void {
    $admin = User::factory()->admin()->create();
    $cashier = User::factory()->cashier()->create();
    Sanctum::actingAs($admin);

    $this->getJson("/api/v1/users/{$cashier->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $cashier->id)
        ->assertJsonPath('data.email', $cashier->email);
});

it('allows an admin to update and deactivate another user while revoking their tokens', function (): void {
    $admin = User::factory()->admin()->create();
    $cashier = User::factory()->cashier()->create();
    $cashier->createToken('pos-counter-1');

    $this->assertDatabaseCount('personal_access_tokens', 1);

    Sanctum::actingAs($admin);

    $this->patchJson("/api/v1/users/{$cashier->id}", [
        'role' => 'manager',
        'is_active' => false,
    ])
        ->assertOk()
        ->assertJsonPath('data.role', 'manager')
        ->assertJsonPath('data.is_active', false);

    $this->assertDatabaseCount('personal_access_tokens', 0);
});

it('prevents an admin from deactivating themselves or changing their own role', function (): void {
    $admin = User::factory()->admin()->create();
    Sanctum::actingAs($admin);

    $this->patchJson("/api/v1/users/{$admin->id}", [
        'is_active' => false,
    ])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'You cannot deactivate your own account.');

    $this->patchJson("/api/v1/users/{$admin->id}", [
        'role' => 'cashier',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'You cannot change your own role.');
});
