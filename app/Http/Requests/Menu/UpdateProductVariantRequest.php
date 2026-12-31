<?php

namespace App\Http\Requests\Menu;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductVariantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $product = $this->route('product');
        $variant = $this->route('variant');

        return [
            'name' => [
                'sometimes',
                'string',
                'max:100',
                Rule::unique('product_variants', 'name')
                    ->where('product_id', $product instanceof Product ? $product->id : 0)
                    ->ignore($variant instanceof ProductVariant ? $variant->id : null),
            ],
            'sku' => [
                'sometimes',
                'nullable',
                'string',
                'max:64',
                Rule::unique('product_variants', 'sku')
                    ->ignore($variant instanceof ProductVariant ? $variant->id : null),
            ],
            'price' => ['sometimes', 'numeric', 'decimal:0,2', 'min:0', 'max:999999.99'],
            'cost_price' => ['sometimes', 'numeric', 'decimal:0,2', 'min:0', 'max:999999.99'],
            'is_default' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
