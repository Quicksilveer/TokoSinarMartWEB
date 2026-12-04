<?php

namespace App\Enums;

enum StatusBayar: string
{
    case Tunai = 'tunai';
    case Utang = 'utang';

    public function label(): string
    {
        return match ($this) {
            self::Tunai => 'Tunai',
            self::Utang => 'Utang dagang',
        };
    }
}
