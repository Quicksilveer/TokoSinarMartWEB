<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Database kosong diisi data uji studi kasus. Database yang sudah berisi data
     * (dipakai bersama aplikasi kasir desktop) hanya dilengkapi akun UAT dan pemasok.
     */
    public function run(): void
    {
        if (User::query()->exists()) {
            $this->call(DataPendukungWebSeeder::class);

            return;
        }

        $this->call(StudiKasusSinarMartSeeder::class);
    }
}
