<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Nomor otomatis berurutan per hari, misalnya TRX-20261205-0007, PO-20261203-0001, RTR-20261206-0001.
 */
class NomorOtomatis
{
    public static function berikutnya(string $awalan, string $tabel, string $kolom, ?CarbonInterface $tanggal = null): string
    {
        $depan = $awalan.'-'.($tanggal ?? now())->format('Ymd').'-';
        $terakhir = DB::table($tabel)->where($kolom, 'like', $depan.'%')->max($kolom);

        return $depan.str_pad((string) ((int) substr((string) $terakhir, -4) + 1), 4, '0', STR_PAD_LEFT);
    }
}
