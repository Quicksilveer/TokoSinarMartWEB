<?php

namespace App\Services;

use App\Models\Transaksi;
use Illuminate\Support\Collection;

/**
 * Menandai transaksi yang diduga kiriman ganda: kasir/shift sama,
 * rincian dan total sama, dan waktunya berdekatan.
 */
class DeteksiDuplikat
{
    public const int JENDELA_MENIT = 5;

    /**
     * Mengembalikan peta id transaksi tersangka => transaksi asli yang mirip.
     *
     * @param  Collection<int, Transaksi>  $daftarTransaksi  harus memuat relasi `detail`
     * @return Collection<int, Transaksi>
     */
    public function temukan(Collection $daftarTransaksi): Collection
    {
        $tersangka = collect();

        $daftarTransaksi
            ->sortBy([['waktu', 'asc'], ['id', 'asc']])
            ->groupBy(fn (Transaksi $transaksi): string => $transaksi->shift_id.'|'.$transaksi->sidikJari())
            ->each(function (Collection $kelompok) use ($tersangka): void {
                $sebelumnya = null;

                foreach ($kelompok->values() as $transaksi) {
                    if ($sebelumnya && $sebelumnya->waktu->diffInMinutes($transaksi->waktu) <= self::JENDELA_MENIT) {
                        $tersangka->put($transaksi->id, $sebelumnya);
                    }

                    $sebelumnya = $transaksi;
                }
            });

        return $tersangka;
    }
}
