<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Manager = 'manager';
    case Cashier = 'cashier';
    case Barista = 'barista';

    /**
     * @return list<string>
     */
    
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}