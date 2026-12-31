<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Menu\StoreProductVariantRequest;
use App\Http\Requests\Menu\UpdateProductVariantRequest;
use App\Http\Resources\ProductVariantResource;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class ProductVariantController extends Controller
{
    public function store(StoreProductVariantRequest $request, Product $product): JsonResponse
    {
        $data = $request->validated();

        /** @var ProductVariant $variant */
        $variant = DB::transaction(function () use ($product, $data): ProductVariant {
            if (($data['is_default'] ?? false) === true) {
                $product->variants()->where('is_default', true)->update(['is_default' => false]);
            }

            return $product->variants()->create($data)->refresh();
        });

        return (new ProductVariantResource($variant))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateProductVariantRequest $request, Product $product, ProductVariant $variant): ProductVariantResource
    {
        $data = $request->validated();

        DB::transaction(function () use ($product, $variant, $data): void {
            if (($data['is_default'] ?? false) === true) {
                $product->variants()
                    ->whereKeyNot($variant->id)
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }

            $variant->update($data);
        });

        return new ProductVariantResource($variant->refresh());
    }

    public function destroy(Product $product, ProductVariant $variant): Response
    {
        DB::transaction(function () use ($product, $variant): void {
            $wasDefault = $variant->is_default;
            $variant->delete();

            if ($wasDefault) {
                $nextDefault = $product->variants()
                    ->where('is_active', true)
                    ->orderBy('id')
                    ->first();

                if ($nextDefault !== null) {
                    $nextDefault->update(['is_default' => true]);
                }
            }
        });

        return response()->noContent();
    }
}
