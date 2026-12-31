<?php

namespace App\Http\Requests\Menu;

use App\Enums\ModifierSelectionType;
use App\Models\ModifierGroup;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateModifierGroupRequest extends FormRequest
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
            'name' => ['sometimes', 'string', 'max:120'],
            'selection_type' => ['sometimes', Rule::enum(ModifierSelectionType::class)],
            'is_required' => ['sometimes', 'boolean'],
            'min_select' => ['sometimes', 'integer', 'min:0', 'max:32767'],
            'max_select' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:32767'],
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

                $group = $this->route('modifier_group');
                if (! $group instanceof ModifierGroup) {
                    return;
                }

                $selectionType = $this->filled('selection_type')
                    ? $this->string('selection_type')->toString()
                    : $group->selection_type->value;
                $isRequired = $this->has('is_required')
                    ? $this->boolean('is_required')
                    : $group->is_required;
                $minSelect = $this->filled('min_select')
                    ? $this->integer('min_select')
                    : $group->min_select;
                $maxSelect = $this->has('max_select')
                    ? ($this->input('max_select') === null ? null : $this->integer('max_select'))
                    : $group->max_select;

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
