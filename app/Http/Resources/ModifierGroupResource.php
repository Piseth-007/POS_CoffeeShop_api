<?php

namespace App\Http\Resources;

use App\Models\ModifierGroup;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ModifierGroup */
class ModifierGroupResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'selection_type' => $this->selection_type->value,
            'is_required' => $this->is_required,
            'min_select' => $this->min_select,
            'max_select' => $this->max_select,
            'sort_order' => $this->whenPivotLoaded('product_modifier_group', function (): ?int {
                $pivot = $this->pivot;

                return $pivot instanceof Pivot ? (int) $pivot->getAttribute('sort_order') : null;
            }),
            'modifiers' => ModifierResource::collection($this->whenLoaded('modifiers')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
