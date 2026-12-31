<?php

namespace App\Models;

use App\Enums\ModifierSelectionType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * @property ModifierSelectionType $selection_type
 * @property-read Pivot|null $pivot
 */
#[Fillable([
    'name',
    'selection_type',
    'is_required',
    'min_select',
    'max_select',
])]
class ModifierGroup extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'selection_type' => ModifierSelectionType::class,
            'is_required' => 'boolean',
            'min_select' => 'integer',
            'max_select' => 'integer',
        ];
    }

    /**
     * @return HasMany<Modifier, $this>
     */
    public function modifiers(): HasMany
    {
        return $this->hasMany(Modifier::class)->orderBy('sort_order');
    }

    /**
     * @return BelongsToMany<Product, $this, Pivot>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_modifier_group')
            ->withPivot('sort_order');
    }
}
