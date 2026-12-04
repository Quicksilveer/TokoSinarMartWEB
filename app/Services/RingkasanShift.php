<?php

namespace App\Services;

use App\Enums\MetodeBayar;
use App\Enums\StatusTransaksi;
use App\Enums\StatusVerifikasi;
use App\Models\Shift;

/**
 * Ringkasan tutup shift (P6): penjualan per metode, uang seharusnya, uang fisik, dan selisih,
 * serta rekonsiliasi setelah transaksi duplikat dikeluarkan dan pengeluaran kas disetujui.
 */
class RingkasanShift
{
    public function __construct(private DeteksiDuplikat $deteksiDuplikat) {}

    /**
     * @return array{
     *     jumlah_transaksi: int,
     *     penjualan_per_metode: array<string, int>,
     *     uang_seharusnya: int,
     *     selisih: int|null,
     *     transaksi_diduga_duplikat: list<string>,
     *     tunai_diduga_duplikat: int,
     *     uang_seharusnya_tanpa_duplikat: int,
     *     selisih_tanpa_duplikat: int|null,
     *     pengeluaran_disetujui: int,
     *     pengeluaran_menunggu: int,
     *     uang_seharusnya_rekonsiliasi: int,
     *     selisih_rekonsiliasi: int|null,
     * }
     */
    public function hitung(Shift $shift): array
    {
        $daftarTransaksi = $shift->transaksi()->with('detail')->orderBy('waktu')->get();
        $daftarPengeluaran = $shift->pengeluaranKas()->get();

        $tersangka = $this->deteksiDuplikat->temukan($daftarTransaksi)->keys();
        $duplikat = $daftarTransaksi->filter(
            fn ($transaksi) => $transaksi->status === StatusTransaksi::Duplikat || $tersangka->contains($transaksi->id),
        );

        $penjualanPerMetode = collect(MetodeBayar::cases())->mapWithKeys(fn (MetodeBayar $metode): array => [
            $metode->value => (int) $daftarTransaksi->where('metode_bayar', $metode)->sum('total'),
        ])->all();

        $uangSeharusnya = $shift->modal_awal + $penjualanPerMetode[MetodeBayar::Tunai->value];
        $tunaiDuplikat = (int) $duplikat->where('metode_bayar', MetodeBayar::Tunai)->sum('total');
        $uangSeharusnyaTanpaDuplikat = $uangSeharusnya - $tunaiDuplikat;
        $pengeluaranDisetujui = (int) $daftarPengeluaran->where('status', StatusVerifikasi::Disetujui)->sum('nominal');
        $uangSeharusnyaRekonsiliasi = $uangSeharusnyaTanpaDuplikat - $pengeluaranDisetujui;
        $selisih = fn (int $seharusnya): ?int => $shift->uang_fisik === null ? null : $shift->uang_fisik - $seharusnya;

        return [
            'jumlah_transaksi' => $daftarTransaksi->count(),
            'penjualan_per_metode' => $penjualanPerMetode,
            'uang_seharusnya' => $uangSeharusnya,
            'selisih' => $selisih($uangSeharusnya),
            'transaksi_diduga_duplikat' => $duplikat->pluck('no_transaksi')->values()->all(),
            'tunai_diduga_duplikat' => $tunaiDuplikat,
            'uang_seharusnya_tanpa_duplikat' => $uangSeharusnyaTanpaDuplikat,
            'selisih_tanpa_duplikat' => $selisih($uangSeharusnyaTanpaDuplikat),
            'pengeluaran_disetujui' => $pengeluaranDisetujui,
            'pengeluaran_menunggu' => (int) $daftarPengeluaran->where('status', StatusVerifikasi::Menunggu)->sum('nominal'),
            'uang_seharusnya_rekonsiliasi' => $uangSeharusnyaRekonsiliasi,
            'selisih_rekonsiliasi' => $selisih($uangSeharusnyaRekonsiliasi),
        ];
    }
}
