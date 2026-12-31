<?php

namespace App\Http\Requests\Menu;

use App\Enums\ModifierSelectionType;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreModifierGroupRequest extends FormRequest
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
        return [
            'name' => ['required', 'string', 'max:120'],
            'selection_type' => ['sometimes', Rule::enum(ModifierSelectionType::class)],
            'is_required' => ['sometimes', 'boolean'],
            'min_select' => ['sometimes', 'integer', 'min:0', 'max:32767'],
            'max_select' => ['nullable', 'integer', 'min:0', 'max:32767'],
        ];
    }

    /**
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $selectionType = $this->filled('selection_type')
                    ? $this->string('selection_type')->toString()
                    : ModifierSelectionType::Single->value;
                $isRequired = $this->has('is_required') ? $this->boolean('is_required') : false;
                $minSelect = $this->filled('min_select') ? $this->integer('min_select') : 0;
                $maxSelect = $this->has('max_select') && $this->input('max_select') !== null
                    ? $this->integer('max_select')
                    : null;

                if ($maxSelect !== null && $maxSelect < $minSelect) {
                    $validator->errors()->add('max_select', 'The max select field must be greater than or equal to min select.');
                }

                if ($isRequired && $minSelect < 1) {
                    $validator->errors()->add('min_select', 'Required modifier groups must have min select of at least 1.');
                }

                if ($selectionType === ModifierSelectionType::Single->value) {
                    if ($minSelect > 1) {
                        $validator->errors()->add('min_select', 'Single-selection modifier groups cannot require more than 1 selection.');
                    }
                    if ($maxSelect !== null && $maxSelect > 1) {
                        $validator->errors()->add('max_select', 'Single-selection modifier groups cannot allow more than 1 selection.');
                    }
                }
            },
        ];
    }
}
