<?php

namespace Database\Seeders;

use App\Enums\Peran;
use App\Models\Pemasok;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Melengkapi database bersama tanpa mengubah data yang sudah ada: akun uji Lembar UAT
 * (owner, gudang1, kasir1) dan 12 pemasok tetap. Aman dijalankan berulang kali.
 */
class DataPendukungWebSeeder extends Seeder
{
    public const array PEMASOK_TETAP = [
        'CV Tirta Makmur', 'UD Sembako Makmur', 'PT Snack Nusantara', 'CV Beras Lumbung Jaya',
        'PT Minyak Sawit Sejahtera', 'UD Gula Manis', 'CV Minuman Segar Abadi', 'PT Teh Wangi Nusantara',
        'UD Sabun Bersih', 'CV Rumah Tangga Sentosa', 'PT Mie Instan Kita', 'UD Telur & Bumbu Dapur',
    ];

    public function run(): void
    {
        foreach ([
            ['owner', 'Pemilik Sinar Mart', Peran::Pemilik],
            ['gudang1', 'Admin Gudang 1', Peran::AdminGudang],
            ['kasir1', 'Kasir 1', Peran::Kasir],
        ] as [$username, $nama, $peran]) {
            User::query()->firstOrCreate(
                ['username' => $username],
                ['nama' => $nama, 'password_hash' => 'password', 'peran' => $peran, 'aktif' => true],
            );
        }

        foreach (self::PEMASOK_TETAP as $indeks => $nama) {
            Pemasok::query()->firstOrCreate(
                ['nama' => $nama],
                ['kontak' => '0815-'.str_pad((string) ($indeks + 1), 4, '0', STR_PAD_LEFT).'-0000'],
            );
        }
    }
}
