<?php

namespace App\Models;

use App\Enums\ShiftStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'opened_at',
    'closed_at',
    'opening_cash',
    'expected_cash',
    'actual_cash',
    'cash_difference',
    'status',
    'notes'
])]
class Shift extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'opened_at'=> 'datetime',
            'closed_at'=> 'datetime',
            'opening_cash' => 'decimal:2',
            'expected_cash' => 'decimal:2',
            'actual_cash' => 'decimal:2',
            'cash_difference' => 'decimal:2',
            'status' => ShiftStatus::class,
        ];
    }
    /**
     * @return BelongsTo<User, $this>
     */
    public function user():BelongsTo
    {
        return $this->belongsTo(User::class);
    }
    /**
     * @return HasMany<CashMovement, $this>
     *
     */
    public function cashMovements(): HasMany
    {
        return $this->hasMany(CashMovement::class);
    }
    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

}
