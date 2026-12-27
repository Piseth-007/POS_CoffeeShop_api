<?php

namespace App\Enums;

enum StockMovementType: string
{
    case Purchase = 'purchase';
    case SaleDeduction = 'sale_deduction';
    case Waste = 'waste';
    case Adjustment = 'adjustment';
    case RefundedRestock = 'refunded_restock';

    /**
     * @return list<string>
     */
    
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}