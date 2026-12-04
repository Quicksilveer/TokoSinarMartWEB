<?php

namespace App\Services;

use App\Enums\StatusTransaksi;
use App\Enums\StatusVerifikasi;
use App\Models\DetailTransaksi;
use App\Models\Kerugian;
use App\Models\Retur;
use App\Models\Transaksi;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Rekap penjualan untuk dashboard dan laporan harian/mingguan/bulanan (P6).
 * Transaksi yang ditandai duplikat tidak dihitung sebagai penjualan.
 */
class LaporanPenjualan
{
    /**
     * @return array{
     *     penjualan: int,
     *     jumlah_transaksi: int,
     *     diskon: int,
     *     hpp: int,
     *     laba_kotor: int,
     *     pengembalian_retur: int,
     *     kerugian: int,
     *     per_metode: Collection<string, int>,
     *     terlaris: Collection<int, object>,
     *     laba_per_barang: Collection<int, object>,
     *     per_hari: Collection<string, object>,
     * }
     */
    public function hitung(CarbonInterface $mulai, CarbonInterface $selesai): array
    {
        $transaksi = Transaksi::query()
            ->where('status', StatusTransaksi::Lunas)
            ->whereBetween('waktu', [$mulai, $selesai]);

        $detail = DetailTransaksi::query()
            ->join('transaksi', 'transaksi.id', '=', 'detail_transaksi.transaksi_id')
            ->where('transaksi.status', StatusTransaksi::Lunas)
            ->whereBetween('transaksi.waktu', [$mulai, $selesai]);

        $labaPerBarang = (clone $detail)
            ->join('barang', 'barang.kode', '=', 'detail_transaksi.kode_barang')
            ->selectRaw('barang.kode, barang.nama, SUM(detail_transaksi.jumlah) as terjual, SUM(detail_transaksi.jumlah * detail_transaksi.harga_satuan) as penjualan, SUM(detail_transaksi.jumlah * detail_transaksi.harga_beli) as hpp, SUM(detail_transaksi.jumlah * (detail_transaksi.harga_satuan - detail_transaksi.harga_beli)) as laba')
            ->groupBy('barang.kode', 'barang.nama')
            ->orderByDesc('laba')
            ->toBase()
            ->get();

        $penjualan = (int) (clone $transaksi)->sum('total');
        $hpp = (int) (clone $detail)->sum(DB::raw('detail_transaksi.jumlah * detail_transaksi.harga_beli'));

        return [
            'penjualan' => $penjualan,
            'jumlah_transaksi' => (clone $transaksi)->count(),
            'diskon' => (int) (clone $transaksi)->sum('diskon'),
            'hpp' => $hpp,
            'laba_kotor' => $penjualan - $hpp,
            'pengembalian_retur' => (int) Retur::query()
                ->where('status', StatusVerifikasi::Disetujui)
                ->whereBetween('disetujui_pada', [$mulai, $selesai])
                ->sum('nilai_pengembalian'),
            'kerugian' => (int) Kerugian::query()
                ->whereBetween('tanggal', [$mulai->toDateString(), $selesai->toDateString()])
                ->sum('nilai'),
            'per_metode' => (clone $transaksi)
                ->selectRaw('metode_bayar, SUM(total) as total')
                ->groupBy('metode_bayar')
                ->pluck('total', 'metode_bayar')
                ->map(fn ($total): int => (int) $total),
            'terlaris' => $labaPerBarang->sortByDesc('terjual')->take(5)->values(),
            'laba_per_barang' => $labaPerBarang,
            'per_hari' => (clone $transaksi)
                ->selectRaw('DATE(waktu) as tanggal, COUNT(*) as jumlah, SUM(total) as total')
                ->groupByRaw('DATE(waktu)')
                ->orderBy('tanggal')
                ->toBase()
                ->get()
                ->keyBy('tanggal'),
        ];
    }
}
