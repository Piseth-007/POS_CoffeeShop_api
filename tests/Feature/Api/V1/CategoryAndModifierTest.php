<?php

use App\Enums\ModifierSelectionType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Modifier;
use App\Models\ModifierGroup;
use App\Models\Product;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('allows all active staff roles to read categories and modifier groups', function (UserRole $role): void {
    $user = User::factory()->withRole($role)->create();
    Sanctum::actingAs($user);

    $this->getJson('/api/v1/categories')->assertOk();
    $this->getJson('/api/v1/modifier-groups')->assertOk();
})->with([
    UserRole::Admin,
    UserRole::Manager,
    UserRole::Cashier,
    UserRole::Barista,
]);

it('forbids cashiers and baristas from mutating categories or modifiers', function (UserRole $role): void {
    $user = User::factory()->withRole($role)->create();
    $category = Category::query()->create(['name' => 'Coffee', 'slug' => 'coffee']);
    $group = ModifierGroup::query()->create(['name' => 'Sugar Level']);

    Sanctum::actingAs($user);

    $this->postJson('/api/v1/categories', ['name' => 'Tea'])->assertForbidden();
    $this->patchJson("/api/v1/categories/{$category->id}", ['name' => 'Hot Coffee'])->assertForbidden();
    $this->deleteJson("/api/v1/categories/{$category->id}")->assertForbidden();

    $this->postJson('/api/v1/modifier-groups', ['name' => 'Ice Level'])->assertForbidden();
    $this->postJson("/api/v1/modifier-groups/{$group->id}/modifiers", ['name' => '50% Sugar'])->assertForbidden();
})->with([
    UserRole::Cashier,
    UserRole::Barista,
]);

it('creates, filters, and updates categories with auto-slug', function (): void {
    $manager = User::factory()->manager()->create();
    Sanctum::actingAs($manager);

    $createResponse = $this->postJson('/api/v1/categories', [
        'name' => 'Espresso & Coffee',
    ]);

    $createResponse
        ->assertCreated()
        ->assertJsonPath('data.name', 'Espresso & Coffee')
        ->assertJsonPath('data.slug', 'espresso-coffee')
        ->assertJsonPath('data.sort_order', 0)
        ->assertJsonPath('data.is_active', true);

    $categoryId = $createResponse->json('data.id');

    Category::query()->create([
        'name' => 'Seasonal Tea',
        'slug' => 'seasonal-tea',
        'is_active' => false,
    ]);

    $this->getJson('/api/v1/categories?is_active=1&search=espresso')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $categoryId);

    // Partial update keeps slug intact and allows keeping own slug
    $this->patchJson("/api/v1/categories/{$categoryId}", [
        'name' => 'Espresso Bar',
        'slug' => 'espresso-coffee',
        'sort_order' => 2,
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Espresso Bar')
        ->assertJsonPath('data.slug', 'espresso-coffee')
        ->assertJsonPath('data.sort_order', 2);
});

it('blocks deleting a category when products exist including soft-deleted ones', function (): void {
    $admin = User::factory()->admin()->create();
    Sanctum::actingAs($admin);

    $category = Category::query()->create(['name' => 'Pastries', 'slug' => 'pastries']);
    $product = Product::query()->create([
        'category_id' => $category->id,
        'name' => 'Croissant',
        'base_price' => 2.50,
    ]);

    // Blocked while product is active
    $this->deleteJson("/api/v1/categories/{$category->id}")->assertConflict();

    // Still blocked after product is soft-deleted (FK restrictOnDelete)
    $product->delete();
    $this->deleteJson("/api/v1/categories/{$category->id}")->assertConflict();

    // Empty category deletes cleanly
    $emptyCategory = Category::query()->create(['name' => 'Empty', 'slug' => 'empty']);
    $this->deleteJson("/api/v1/categories/{$emptyCategory->id}")->assertNoContent();
    $this->assertDatabaseMissing('categories', ['id' => $emptyCategory->id]);
});

it('validates modifier group selection rules on create and partial update', function (): void {
    $manager = User::factory()->manager()->create();
    Sanctum::actingAs($manager);

    // max_select < min_select
    $this->postJson('/api/v1/modifier-groups', [
        'name' => 'Bad Range',
        'selection_type' => 'multiple',
        'min_select' => 3,
        'max_select' => 1,
    ])->assertUnprocessable()->assertJsonValidationErrors(['max_select']);

    // single selection cannot allow max_select > 1
    $this->postJson('/api/v1/modifier-groups', [
        'name' => 'Bad Single',
        'selection_type' => 'single',
        'max_select' => 2,
    ])->assertUnprocessable()->assertJsonValidationErrors(['max_select']);

    // required group needs min_select >= 1
    $this->postJson('/api/v1/modifier-groups', [
        'name' => 'Bad Required',
        'is_required' => true,
        'min_select' => 0,
    ])->assertUnprocessable()->assertJsonValidationErrors(['min_select']);

    $group = ModifierGroup::query()->create([
        'name' => 'Add-ons',
        'selection_type' => ModifierSelectionType::Multiple,
        'is_required' => false,
        'min_select' => 0,
        'max_select' => 3,
    ]);

    // Partial update violating existing max_select = 3
    $this->patchJson("/api/v1/modifier-groups/{$group->id}", [
        'min_select' => 4,
    ])->assertUnprocessable()->assertJsonValidationErrors(['max_select']);
});

it('manages scoped modifiers and keeps a single default on single-select groups', function (): void {
    $admin = User::factory()->admin()->create();
    Sanctum::actingAs($admin);

    $sugarGroup = ModifierGroup::query()->create([
        'name' => 'Sugar Level',
        'selection_type' => ModifierSelectionType::Single,
        'is_required' => true,
        'min_select' => 1,
        'max_select' => 1,
    ]);

    $otherGroup = ModifierGroup::query()->create([
        'name' => 'Ice Level',
        'selection_type' => ModifierSelectionType::Single,
    ]);

    $first = $this->postJson("/api/v1/modifier-groups/{$sugarGroup->id}/modifiers", [
        'name' => '100% Sugar',
        'is_default' => true,
        'sort_order' => 1,
    ])->assertCreated()->json('data.id');

    // Duplicate name inside same group rejected
    $this->postJson("/api/v1/modifier-groups/{$sugarGroup->id}/modifiers", [
        'name' => '100% Sugar',
    ])->assertUnprocessable()->assertJsonValidationErrors(['name']);

    // New default resets previous default in single-select group
    $second = $this->postJson("/api/v1/modifier-groups/{$sugarGroup->id}/modifiers", [
        'name' => '50% Sugar',
        'is_default' => true,
        'sort_order' => 2,
    ])->assertCreated()->json('data.id');

    expect(Modifier::query()->findOrFail($first)->is_default)->toBeFalse();
    expect(Modifier::query()->findOrFail($second)->is_default)->toBeTrue();

    // Scoped route rejects mismatched parent group with 404
    $this->patchJson("/api/v1/modifier-groups/{$otherGroup->id}/modifiers/{$second}", [
        'name' => 'Wrong Group',
    ])->assertNotFound();

    $this->deleteJson("/api/v1/modifier-groups/{$sugarGroup->id}/modifiers/{$second}")
        ->assertNoContent();
});
