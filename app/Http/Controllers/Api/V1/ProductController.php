<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Menu\StoreProductRequest;
use App\Http\Requests\Menu\SyncProductModifierGroupsRequest;
use App\Http\Requests\Menu\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ProductController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Product::query()
            ->with(['category', 'variants', 'modifierGroups.modifiers'])
            ->orderBy('sort_order')
            ->orderBy('id');

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }
        if ($request->filled('is_available')) {
            $query->where('is_available', $request->boolean('is_available'));
        }
        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search): void {
                $q->whereLike('name', "%{$search}%")
                    ->orWhereLike('sku', "%{$search}%");
            });
        }

        return ProductResource::collection($query->paginate(15));
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = Product::query()->create($request->validated())->refresh();
        $product->load(['category', 'variants', 'modifierGroups.modifiers']);

        return (new ProductResource($product))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Product $product): ProductResource
    {
        $product->load(['category', 'variants', 'modifierGroups.modifiers']);

        return new ProductResource($product);
    }

    public function update(UpdateProductRequest $request, Product $product): ProductResource
    {
        $product->update($request->validated());
        $product->load(['category', 'variants', 'modifierGroups.modifiers']);

        return new ProductResource($product);
    }

    public function destroy(Product $product): Response
    {
        $product->delete();

        return response()->noContent();
    }

    public function syncModifierGroups(SyncProductModifierGroupsRequest $request, Product $product): ProductResource
    {
        /** @var list<array{modifier_group_id: int, sort_order?: int}> $groups */
        $groups = $request->validated('modifier_groups');

        $syncData = [];
        foreach ($groups as $index => $item) {
            $syncData[$item['modifier_group_id']] = [
                'sort_order' => $item['sort_order'] ?? $index,
            ];
        }

        $product->modifierGroups()->sync($syncData);
        $product->load(['category', 'variants', 'modifierGroups.modifiers']);

        return new ProductResource($product);
    }
}
