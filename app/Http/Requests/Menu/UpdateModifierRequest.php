<?php

namespace App\Http\Requests\Menu;

use App\Models\Modifier;
use App\Models\ModifierGroup;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateModifierRequest extends FormRequest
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
        $group = $this->route('modifier_group');
        $modifier = $this->route('modifier');

        return [
            'name' => [
                'sometimes',
                'string',
                'max:120',
                Rule::unique('modifiers', 'name')
                    ->where('modifier_group_id', $group instanceof ModifierGroup ? $group->id : 0)
                    ->ignore($modifier instanceof Modifier ? $modifier->id : null),
            ],
            'price_adjustment' => ['sometimes', 'numeric', 'decimal:0,2', 'min:-99999.99', 'max:99999.99'],
            'is_default' => ['sometimes', 'boolean'],
            'is_available' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
