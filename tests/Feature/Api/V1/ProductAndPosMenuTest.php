<?php

use App\Enums\ModifierSelectionType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Modifier;
use App\Models\ModifierGroup;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('allows all active staff roles to read products and POS menu', function (UserRole $role): void {
    $user = User::factory()->withRole($role)->create();
    $category = Category::query()->create(['name' => 'Coffee', 'slug' => 'coffee']);
    $product = Product::query()->create([
        'category_id' => $category->id,
        'name' => 'Latte',
        'base_price' => 3.50,
    ]);

    Sanctum::actingAs($user);

    $this->getJson('/api/v1/products')->assertOk();
    $this->getJson("/api/v1/products/{$product->id}")->assertOk();
    $this->getJson('/api/v1/pos/menu')->assertOk();
})->with([
    UserRole::Admin,
    UserRole::Manager,
    UserRole::Cashier,
    UserRole::Barista,
]);

it('forbids cashiers and baristas from mutating products, sync, or variants', function (UserRole $role): void {
    $user = User::factory()->withRole($role)->create();
    $category = Category::query()->create(['name' => 'Coffee', 'slug' => 'coffee']);
    $product = Product::query()->create([
        'category_id' => $category->id,
        'name' => 'Latte',
        'base_price' => 3.50,
    ]);
    $variant = ProductVariant::query()->create([
        'product_id' => $product->id,
        'name' => 'Iced',
        'price' => 3.50,
    ]);

    Sanctum::actingAs($user);

    $this->postJson('/api/v1/products', [
        'category_id' => $category->id,
        'name' => 'Mocha',
        'base_price' => 4.00,
    ])->assertForbidden();

    $this->patchJson("/api/v1/products/{$product->id}", ['name' => 'Caffe Latte'])->assertForbidden();
    $this->deleteJson("/api/v1/products/{$product->id}")->assertForbidden();
    $this->putJson("/api/v1/products/{$product->id}/modifier-groups", ['modifier_groups' => []])->assertForbidden();
    $this->postJson("/api/v1/products/{$product->id}/variants", ['name' => 'Hot', 'price' => 3.25])->assertForbidden();
    $this->patchJson("/api/v1/products/{$product->id}/variants/{$variant->id}", ['price' => 3.75])->assertForbidden();
    $this->deleteJson("/api/v1/products/{$product->id}/variants/{$variant->id}")->assertForbidden();
})->with([
    UserRole::Cashier,
    UserRole::Barista,
]);

it('creates, filters, updates, and soft-deletes products', function (): void {
    $manager = User::factory()->manager()->create();
    Sanctum::actingAs($manager);

    $coffee = Category::query()->create(['name' => 'Coffee', 'slug' => 'coffee']);
    $tea = Category::query()->create(['name' => 'Tea', 'slug' => 'tea']);

    $createdId = $this->postJson('/api/v1/products', [
        'category_id' => $coffee->id,
        'name' => 'Caffe Latte',
        'sku' => 'COF-LAT',
        'base_price' => 3.50,
    ])
        ->assertCreated()
        ->assertJsonPath('data.sku', 'COF-LAT')
        ->assertJsonPath('data.base_price', '3.50')
        ->assertJsonPath('data.is_available', true)
        ->json('data.id');

    Product::query()->create([
        'category_id' => $tea->id,
        'name' => 'Matcha Latte',
        'sku' => 'TEA-MTC',
        'base_price' => 3.75,
        'is_available' => false,
    ]);

    // Filter by category_id + is_available + SKU search
    $this->getJson("/api/v1/products?category_id={$coffee->id}&is_available=1&search=COF-LAT")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $createdId);

    // Update keeping own SKU
    $this->patchJson("/api/v1/products/{$createdId}", [
        'name' => 'Signature Latte',
        'sku' => 'COF-LAT',
        'base_price' => 3.80,
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Signature Latte')
        ->assertJsonPath('data.base_price', '3.80');

    // Soft-delete
    $this->deleteJson("/api/v1/products/{$createdId}")->assertNoContent();
    $this->assertSoftDeleted('products', ['id' => $createdId]);
});

it('syncs product modifier groups with pivot sort order and allows detaching all', function (): void {
    $admin = User::factory()->admin()->create();
    Sanctum::actingAs($admin);

    $category = Category::query()->create(['name' => 'Coffee', 'slug' => 'coffee']);
    $product = Product::query()->create([
        'category_id' => $category->id,
        'name' => 'Americano',
        'base_price' => 2.75,
    ]);

    $sugar = ModifierGroup::query()->create(['name' => 'Sugar Level']);
    $ice = ModifierGroup::query()->create(['name' => 'Ice Level']);

    // Duplicate modifier_group_id rejected
    $this->putJson("/api/v1/products/{$product->id}/modifier-groups", [
        'modifier_groups' => [
            ['modifier_group_id' => $sugar->id, 'sort_order' => 1],
            ['modifier_group_id' => $sugar->id, 'sort_order' => 2],
        ],
    ])->assertUnprocessable();

    // Sync with custom sort_order (Ice first, Sugar second)
    $this->putJson("/api/v1/products/{$product->id}/modifier-groups", [
        'modifier_groups' => [
            ['modifier_group_id' => $sugar->id, 'sort_order' => 2],
            ['modifier_group_id' => $ice->id, 'sort_order' => 1],
        ],
    ])
        ->assertOk()
        ->assertJsonCount(2, 'data.modifier_groups')
        ->assertJsonPath('data.modifier_groups.0.id', $ice->id)
        ->assertJsonPath('data.modifier_groups.0.sort_order', 1)
        ->assertJsonPath('data.modifier_groups.1.id', $sugar->id)
        ->assertJsonPath('data.modifier_groups.1.sort_order', 2);

    // Detach all
    $this->putJson("/api/v1/products/{$product->id}/modifier-groups", [
        'modifier_groups' => [],
    ])
        ->assertOk()
        ->assertJsonCount(0, 'data.modifier_groups');
});

it('maintains a single default variant per product and promotes next active variant on delete', function (): void {
    $admin = User::factory()->admin()->create();
    Sanctum::actingAs($admin);

    $category = Category::query()->create(['name' => 'Coffee', 'slug' => 'coffee']);
    $product = Product::query()->create([
        'category_id' => $category->id,
        'name' => 'Caffe Latte',
        'base_price' => 3.50,
    ]);
    $otherProduct = Product::query()->create([
        'category_id' => $category->id,
        'name' => 'Americano',
        'base_price' => 2.75,
    ]);

    $hotId = $this->postJson("/api/v1/products/{$product->id}/variants", [
        'name' => 'Hot (12oz)',
        'sku' => 'LAT-H12',
        'price' => 3.25,
        'cost_price' => 0.90,
        'is_default' => true,
    ])->assertCreated()->json('data.id');

    // Duplicate variant name on same product rejected
    $this->postJson("/api/v1/products/{$product->id}/variants", [
        'name' => 'Hot (12oz)',
        'price' => 3.25,
    ])->assertUnprocessable()->assertJsonValidationErrors(['name']);

    // Creating a new default resets the previous default
    $icedId = $this->postJson("/api/v1/products/{$product->id}/variants", [
        'name' => 'Iced (16oz)',
        'sku' => 'LAT-I16',
        'price' => 3.50,
        'cost_price' => 1.05,
        'is_default' => true,
    ])->assertCreated()->json('data.id');

    expect(ProductVariant::query()->findOrFail($hotId)->is_default)->toBeFalse();
    expect(ProductVariant::query()->findOrFail($icedId)->is_default)->toBeTrue();

    // Updating another variant to default resets previous default
    $this->patchJson("/api/v1/products/{$product->id}/variants/{$hotId}", [
        'is_default' => true,
    ])->assertOk()->assertJsonPath('data.is_default', true);

    expect(ProductVariant::query()->findOrFail($icedId)->is_default)->toBeFalse();

    // Scoped route rejects mismatched product with 404
    $this->patchJson("/api/v1/products/{$otherProduct->id}/variants/{$hotId}", [
        'price' => 9.99,
    ])->assertNotFound();

    // Deleting the default variant promotes the remaining active variant
    $this->deleteJson("/api/v1/products/{$product->id}/variants/{$hotId}")->assertNoContent();
    expect(ProductVariant::query()->findOrFail($icedId)->is_default)->toBeTrue();
});

it('returns filtered POS menu and hides variant cost_price from cashiers', function (): void {
    $activeCategory = Category::query()->create(['name' => 'Espresso', 'slug' => 'espresso', 'sort_order' => 1, 'is_active' => true]);
    $emptyCategory = Category::query()->create(['name' => 'Empty Tab', 'slug' => 'empty-tab', 'sort_order' => 2, 'is_active' => true]);
    $inactiveCategory = Category::query()->create(['name' => 'Archived', 'slug' => 'archived', 'sort_order' => 3, 'is_active' => false]);

    $latte = Product::query()->create([
        'category_id' => $activeCategory->id,
        'name' => 'Caffe Latte',
        'base_price' => 3.50,
        'is_available' => true,
        'sort_order' => 1,
    ]);

    // Unavailable product in active category (should be excluded)
    Product::query()->create([
        'category_id' => $activeCategory->id,
        'name' => 'Sold Out Mocha',
        'base_price' => 4.00,
        'is_available' => false,
    ]);

    // Product in inactive category (should be excluded)
    Product::query()->create([
        'category_id' => $inactiveCategory->id,
        'name' => 'Old Drink',
        'base_price' => 3.00,
        'is_available' => true,
    ]);

    // Empty category only has an unavailable product (category should be excluded)
    Product::query()->create([
        'category_id' => $emptyCategory->id,
        'name' => 'Unavailable Cookie',
        'base_price' => 2.00,
        'is_available' => false,
    ]);

    ProductVariant::query()->create([
        'product_id' => $latte->id,
        'name' => 'Hot (12oz)',
        'price' => 3.25,
        'cost_price' => 0.90,
        'is_default' => false,
        'is_active' => true,
    ]);
    ProductVariant::query()->create([
        'product_id' => $latte->id,
        'name' => 'Iced (16oz)',
        'price' => 3.50,
        'cost_price' => 1.05,
        'is_default' => true,
        'is_active' => true,
    ]);
    ProductVariant::query()->create([
        'product_id' => $latte->id,
        'name' => 'Discontinued Size',
        'price' => 5.00,
        'cost_price' => 1.50,
        'is_default' => false,
        'is_active' => false,
    ]);

    $sugar = ModifierGroup::query()->create([
        'name' => 'Sugar Level',
        'selection_type' => ModifierSelectionType::Single,
        'is_required' => true,
        'min_select' => 1,
        'max_select' => 1,
    ]);
    Modifier::query()->create(['modifier_group_id' => $sugar->id, 'name' => '50% Sugar', 'is_available' => true, 'sort_order' => 1]);
    Modifier::query()->create(['modifier_group_id' => $sugar->id, 'name' => 'Unavailable Syrup', 'is_available' => false, 'sort_order' => 2]);

    $latte->modifierGroups()->sync([$sugar->id => ['sort_order' => 1]]);

    // Cashier sees filtered POS menu WITHOUT cost_price
    $cashier = User::factory()->cashier()->create();
    Sanctum::actingAs($cashier);

    $this->getJson('/api/v1/pos/menu')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Espresso')
        ->assertJsonCount(1, 'data.0.products')
        ->assertJsonPath('data.0.products.0.name', 'Caffe Latte')
        ->assertJsonCount(2, 'data.0.products.0.variants')
        ->assertJsonPath('data.0.products.0.variants.0.name', 'Iced (16oz)')
        ->assertJsonMissingPath('data.0.products.0.variants.0.cost_price')
        ->assertJsonCount(1, 'data.0.products.0.modifier_groups')
        ->assertJsonCount(1, 'data.0.products.0.modifier_groups.0.modifiers')
        ->assertJsonPath('data.0.products.0.modifier_groups.0.modifiers.0.name', '50% Sugar');

    // Manager sees cost_price on the same endpoint
    $manager = User::factory()->manager()->create();
    Sanctum::actingAs($manager);

    $this->getJson('/api/v1/pos/menu')
        ->assertOk()
        ->assertJsonPath('data.0.products.0.variants.0.cost_price', '1.05');
});
