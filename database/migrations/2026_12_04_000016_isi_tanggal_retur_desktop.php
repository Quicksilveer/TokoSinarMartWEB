<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Retur buatan aplikasi desktop tidak punya created_at, sehingga "Tanggal retur" tampil "-".
 * Tanggalnya diambil dari nomor retur (format RTR-YYYYMMDD-NNNN).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('retur')->whereNull('created_at')->orderBy('id')->each(function (object $retur): void {
            if (preg_match('/^RTR-(\d{4})(\d{2})(\d{2})-/', (string) $retur->no_retur, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
                DB::table('retur')->where('id', $retur->id)->update(['created_at' => "{$m[1]}-{$m[2]}-{$m[3]} 00:00:00"]);
            }
        });
    }

    public function down(): void
    {
        // Tidak dikembalikan: tanggal turunan dari nomor retur tetap valid.
    }
};
