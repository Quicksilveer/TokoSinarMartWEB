<?php

namespace App\Enums;

enum StatusTransaksi: string
{
    case Lunas = 'lunas';
    case Duplikat = 'diduga_duplikat';

    public function label(): string
    {
        return match ($this) {
            self::Lunas => 'Lunas',
            self::Duplikat => 'Ditandai duplikat',
        };
    }
}
