<?php

namespace App\Enums;

enum StatusPesanan: string
{
    case MenungguPenerimaan = 'menunggu_penerimaan';
    case Diterima = 'diterima';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::MenungguPenerimaan => 'Menunggu Penerimaan',
            self::Diterima => 'Diterima',
            self::Dibatalkan => 'Dibatalkan',
        };
    }
}
