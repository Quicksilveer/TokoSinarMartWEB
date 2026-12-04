<?php

namespace Database\Seeders;

use App\Enums\Peran;
use App\Models\Pemasok;
use App\Models\Penerimaan;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Melengkapi database bersama tanpa mengubah data yang sudah ada: akun uji Lembar UAT
 * (owner, gudang1, kasir1, pemasok1, pemasok2) dan 12 pemasok tetap. Aman dijalankan berulang kali.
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

        $this->buatAkunPemasok();
    }

    /**
     * pemasok1 mewakili pemasok faktur air mineral (Bukti 3); pemasok2 pemasok lain,
     * dipakai untuk menguji bahwa data antarpemasok tidak saling terlihat.
     */
    private function buatAkunPemasok(): void
    {
        $pemasokUtama = Penerimaan::query()->oldest('id')->value('pemasok_id')
            ?? Pemasok::query()->oldest('id')->value('id');
        $pemasokLain = Pemasok::query()->whereKeyNot($pemasokUtama)->oldest('id')->value('id');

        foreach ([['pemasok1', $pemasokUtama], ['pemasok2', $pemasokLain]] as [$username, $pemasokId]) {
            if (! $pemasokId) {
                continue;
            }

            User::query()->firstOrCreate(
                ['username' => $username],
                ['nama' => 'Akun '.Pemasok::query()->find($pemasokId)->nama, 'password_hash' => 'password', 'peran' => Peran::Pemasok, 'aktif' => true, 'pemasok_id' => $pemasokId],
            );
        }
    }
}
