<?php

namespace App\Http\Requests\Menu;

use App\Models\Product;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductVariantRequest extends FormRequest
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

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('product_variants', 'name')
                    ->where('product_id', $product instanceof Product ? $product->id : 0),
            ],
            'sku' => ['nullable', 'string', 'max:64', 'unique:product_variants,sku'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999.99'],
            'cost_price' => ['sometimes', 'numeric', 'decimal:0,2', 'min:0', 'max:999999.99'],
            'is_default' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
