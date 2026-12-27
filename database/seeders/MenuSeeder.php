<?php

namespace Database\Seeders;

use App\Enums\ModifierSelectionType;
use App\Models\Category;
use App\Models\Modifier;
use App\Models\ModifierGroup;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Categories
        $espresso = Category::query()->updateOrCreate(
            ['slug' => 'espresso-coffee'],
            ['name' => 'Espresso & Coffee', 'sort_order' => 1, 'is_active' => true],
        );

        $tea = Category::query()->updateOrCreate(
            ['slug' => 'tea-matcha'],
            ['name' => 'Tea & Matcha', 'sort_order' => 2, 'is_active' => true],
        );

        $pastries = Category::query()->updateOrCreate(
            ['slug' => 'pastries'],
            ['name' => 'Pastries', 'sort_order' => 3, 'is_active' => true],
        );

        // 2. Modifier Groups & Options
        $sugarGroup = ModifierGroup::query()->firstOrCreate(
            ['name' => 'Sugar Level'],
            [
                'selection_type' => ModifierSelectionType::Single,
                'is_required' => true,
                'min_select' => 1,
                'max_select' => 1,
            ],
        );

        foreach (['0% Sugar', '25% Sugar', '50% Sugar', '75% Sugar', '100% Sugar'] as $index => $label) {
            Modifier::query()->updateOrCreate(
                ['modifier_group_id' => $sugarGroup->id, 'name' => $label],
                [
                    'price_adjustment' => 0.00,
                    'is_default' => $label === '100% Sugar',
                    'is_available' => true,
                    'sort_order' => $index + 1,
                ],
            );
        }

        $iceGroup = ModifierGroup::query()->firstOrCreate(
            ['name' => 'Ice Level'],
            [
                'selection_type' => ModifierSelectionType::Single,
                'is_required' => false,
                'min_select' => 0,
                'max_select' => 1,
            ],
        );

        foreach (['No Ice', 'Less Ice', 'Normal Ice', 'Extra Ice'] as $index => $label) {
            Modifier::query()->updateOrCreate(
                ['modifier_group_id' => $iceGroup->id, 'name' => $label],
                [
                    'price_adjustment' => 0.00,
                    'is_default' => $label === 'Normal Ice',
                    'is_available' => true,
                    'sort_order' => $index + 1,
                ],
            );
        }

        $milkGroup = ModifierGroup::query()->firstOrCreate(
            ['name' => 'Milk Option'],
            [
                'selection_type' => ModifierSelectionType::Single,
                'is_required' => false,
                'min_select' => 0,
                'max_select' => 1,
            ],
        );

        $milks = [
            ['name' => 'Whole Milk', 'price' => 0.00, 'default' => true],
            ['name' => 'Oat Milk', 'price' => 0.75, 'default' => false],
            ['name' => 'Soy Milk', 'price' => 0.50, 'default' => false],
        ];

        foreach ($milks as $index => $milk) {
            Modifier::query()->updateOrCreate(
                ['modifier_group_id' => $milkGroup->id, 'name' => $milk['name']],
                [
                    'price_adjustment' => $milk['price'],
                    'is_default' => $milk['default'],
                    'is_available' => true,
                    'sort_order' => $index + 1,
                ],
            );
        }

        $addonsGroup = ModifierGroup::query()->firstOrCreate(
            ['name' => 'Add-ons'],
            [
                'selection_type' => ModifierSelectionType::Multiple,
                'is_required' => false,
                'min_select' => 0,
                'max_select' => 3,
            ],
        );

        $addons = [
            ['name' => 'Extra Espresso Shot', 'price' => 0.80],
            ['name' => 'Whipped Cream', 'price' => 0.50],
            ['name' => 'Caramel Drizzle', 'price' => 0.40],
        ];

        foreach ($addons as $index => $addon) {
            Modifier::query()->updateOrCreate(
                ['modifier_group_id' => $addonsGroup->id, 'name' => $addon['name']],
                [
                    'price_adjustment' => $addon['price'],
                    'is_default' => false,
                    'is_available' => true,
                    'sort_order' => $index + 1,
                ],
            );
        }

        // 3. Products & Variants
        $latte = Product::query()->updateOrCreate(
            ['sku' => 'COF-LAT'],
            [
                'category_id' => $espresso->id,
                'name' => 'Caffe Latte',
                'description' => 'Double espresso with silky steamed or cold milk.',
                'base_price' => 3.50,
                'is_available' => true,
                'sort_order' => 1,
            ],
        );

        $this->seedVariants($latte, [
            ['name' => 'Hot (12oz)', 'sku' => 'COF-LAT-H12', 'price' => 3.25, 'cost' => 0.90, 'default' => false],
            ['name' => 'Iced (16oz)', 'sku' => 'COF-LAT-I16', 'price' => 3.50, 'cost' => 1.05, 'default' => true],
            ['name' => 'Large (22oz)', 'sku' => 'COF-LAT-L22', 'price' => 4.25, 'cost' => 1.35, 'default' => false],
        ]);

        $latte->modifierGroups()->sync([
            $sugarGroup->id => ['sort_order' => 1],
            $iceGroup->id => ['sort_order' => 2],
            $milkGroup->id => ['sort_order' => 3],
            $addonsGroup->id => ['sort_order' => 4],
        ]);

        $americano = Product::query()->updateOrCreate(
            ['sku' => 'COF-AMR'],
            [
                'category_id' => $espresso->id,
                'name' => 'Americano',
                'description' => 'Rich double espresso topped with hot or cold water.',
                'base_price' => 2.75,
                'is_available' => true,
                'sort_order' => 2,
            ],
        );

        $this->seedVariants($americano, [
            ['name' => 'Hot (12oz)', 'sku' => 'COF-AMR-H12', 'price' => 2.50, 'cost' => 0.55, 'default' => false],
            ['name' => 'Iced (16oz)', 'sku' => 'COF-AMR-I16', 'price' => 2.75, 'cost' => 0.65, 'default' => true],
        ]);

        $americano->modifierGroups()->sync([
            $sugarGroup->id => ['sort_order' => 1],
            $iceGroup->id => ['sort_order' => 2],
            $addonsGroup->id => ['sort_order' => 3],
        ]);

        $matcha = Product::query()->updateOrCreate(
            ['sku' => 'TEA-MTC'],
            [
                'category_id' => $tea->id,
                'name' => 'Matcha Latte',
                'description' => 'Ceremonial grade Japanese matcha whisked with milk.',
                'base_price' => 3.75,
                'is_available' => true,
                'sort_order' => 1,
            ],
        );

        $this->seedVariants($matcha, [
            ['name' => 'Hot (12oz)', 'sku' => 'TEA-MTC-H12', 'price' => 3.50, 'cost' => 1.15, 'default' => false],
            ['name' => 'Iced (16oz)', 'sku' => 'TEA-MTC-I16', 'price' => 3.75, 'cost' => 1.25, 'default' => true],
        ]);

        $matcha->modifierGroups()->sync([
            $sugarGroup->id => ['sort_order' => 1],
            $iceGroup->id => ['sort_order' => 2],
            $milkGroup->id => ['sort_order' => 3],
        ]);

        $croissant = Product::query()->updateOrCreate(
            ['sku' => 'PAS-CRO'],
            [
                'category_id' => $pastries->id,
                'name' => 'Butter Croissant',
                'description' => 'Flaky freshly baked French butter croissant.',
                'base_price' => 2.50,
                'is_available' => true,
                'sort_order' => 1,
            ],
        );

        $this->seedVariants($croissant, [
            ['name' => 'Regular', 'sku' => 'PAS-CRO-REG', 'price' => 2.50, 'cost' => 0.85, 'default' => true],
        ]);
    }

    /**
     * @param  list<array{name: string, sku: string, price: float, cost: float, default: bool}>  $variants
     */
    private function seedVariants(Product $product, array $variants): void
    {
        foreach ($variants as $variant) {
            ProductVariant::query()->updateOrCreate(
                ['product_id' => $product->id, 'name' => $variant['name']],
                [
                    'sku' => $variant['sku'],
                    'price' => $variant['price'],
                    'cost_price' => $variant['cost'],
                    'is_default' => $variant['default'],
                    'is_active' => true,
                ],
            );
        }
    }
}
