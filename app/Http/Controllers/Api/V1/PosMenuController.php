<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Models\Modifier;
use App\Models\ModifierGroup;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PosMenuController extends Controller
{
    public function __invoke(): AnonymousResourceCollection
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->whereHas(
                'products',
                /** @param Builder<Product> $query */
                function (Builder $query): void {
                    $query->where('is_available', true);
                }
            )
            ->with([
                'products' =>
                /** @param HasMany<Product, Category> $query */
                function (HasMany $query): void {
                    $query->where('is_available', true)
                        ->orderBy('sort_order')
                        ->orderBy('id');
                },
                'products.variants' =>
                /** @param HasMany<ProductVariant, Product> $query */
                function (HasMany $query): void {
                    $query->where('is_active', true)
                        ->orderByDesc('is_default')
                        ->orderBy('id');
                },
                'products.modifierGroups.modifiers' =>
                /** @param HasMany<Modifier, ModifierGroup> $query */
                function (HasMany $query): void {
                    $query->where('is_available', true);
                },
            ])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return CategoryResource::collection($categories);
    }
}
