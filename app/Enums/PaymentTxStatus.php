<?php

namespace App\Enums;

enum PaymentTxStatus: string
{
    case Completed = 'completed';
    case Voided = 'voided';
    case Refunded = 'refunded';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
