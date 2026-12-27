<?php

namespace Database\Seeders;

use App\Enums\IngredientUnit;
use App\Models\Ingredient;
use App\Models\Modifier;
use App\Models\ProductVariant;
use App\Models\Recipe;
use Illuminate\Database\Seeder;

class InventorySeeder extends Seeder
{
    public function run(): void
    {
        $beans = Ingredient::query()->updateOrCreate(
            ['name' => 'House Espresso Beans'],
            [
                'unit' => IngredientUnit::Gram,
                'current_stock' => 5000.000,
                'low_stock_threshold' => 1000.000,
                'unit_cost' => 0.0250,
                'is_active' => true,
            ],
        );

        $milk = Ingredient::query()->updateOrCreate(
            ['name' => 'Whole Milk'],
            [
                'unit' => IngredientUnit::Milliliter,
                'current_stock' => 10000.000,
                'low_stock_threshold' => 2000.000,
                'unit_cost' => 0.0020,
                'is_active' => true,
            ],
        );

        $oatMilk = Ingredient::query()->updateOrCreate(
            ['name' => 'Oat Milk'],
            [
                'unit' => IngredientUnit::Milliliter,
                'current_stock' => 4000.000,
                'low_stock_threshold' => 1000.000,
                'unit_cost' => 0.0045,
                'is_active' => true,
            ],
        );

        $icedCup = Ingredient::query()->updateOrCreate(
            ['name' => 'Iced Cup 16oz'],
            [
                'unit' => IngredientUnit::Pieces,
                'current_stock' => 300.000,
                'low_stock_threshold' => 50.000,
                'unit_cost' => 0.0800,
                'is_active' => true,
            ],
        );

        // Variant recipe: Caffe Latte Iced (16oz) = 18g beans + 180ml milk + 1 iced cup
        $icedLatte = ProductVariant::query()->where('sku', 'COF-LAT-I16')->first();
        if ($icedLatte !== null) {
            foreach ([[$beans, 18.000], [$milk, 180.000], [$icedCup, 1.000]] as [$ingredient, $qty]) {
                Recipe::query()->updateOrCreate(
                    ['product_variant_id' => $icedLatte->id, 'ingredient_id' => $ingredient->id],
                    ['modifier_id' => null, 'quantity_required' => $qty],
                );
            }
        }

        // Modifier recipe: Extra Espresso Shot = +9g beans
        $extraShot = Modifier::query()->where('name', 'Extra Espresso Shot')->first();
        if ($extraShot !== null) {
            Recipe::query()->updateOrCreate(
                ['modifier_id' => $extraShot->id, 'ingredient_id' => $beans->id],
                ['product_variant_id' => null, 'quantity_required' => 9.000],
            );
        }

        // Modifier recipe: Oat Milk = 180ml oat milk
        $oatModifier = Modifier::query()->where('name', 'Oat Milk')->first();
        if ($oatModifier !== null) {
            Recipe::query()->updateOrCreate(
                ['modifier_id' => $oatModifier->id, 'ingredient_id' => $oatMilk->id],
                ['product_variant_id' => null, 'quantity_required' => 180.000],
            );
        }
    }
}
