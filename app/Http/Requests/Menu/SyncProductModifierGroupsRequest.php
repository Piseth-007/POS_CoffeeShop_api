<?php

namespace App\Http\Requests\Menu;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SyncProductModifierGroupsRequest extends FormRequest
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
            'modifier_groups' => ['present', 'array'],
            'modifier_groups.*.modifier_group_id' => ['required', 'integer', 'distinct', 'exists:modifier_groups,id'],
            'modifier_groups.*.sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
