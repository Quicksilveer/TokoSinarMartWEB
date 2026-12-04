<?php

namespace App\Enums;

enum Peran: string
{
    case Pemilik = 'pemilik';
    case Kasir = 'kasir';
    case AdminGudang = 'admin_gudang';
    case Pemasok = 'pemasok';

    public function label(): string
    {
        return match ($this) {
            self::Pemilik => 'Pemilik',
            self::Kasir => 'Kasir',
            self::AdminGudang => 'Admin Gudang',
            self::Pemasok => 'Pemasok',
        };
    }
}
