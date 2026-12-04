<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Services\LaporanPenjualan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Laporan harian, mingguan, dan bulanan untuk pemilik (P6), siap cetak dan ekspor CSV.
 */
class LaporanController extends Controller
{
    public function index(Request $request, LaporanPenjualan $laporan): View
    {
        [$periode, $tanggal, $mulai, $selesai] = $this->periode($request);

        return view('laporan.index', [
            'periode' => $periode,
            'tanggal' => $tanggal,
            'mulai' => $mulai,
            'selesai' => $selesai,
            'ringkasan' => $laporan->hitung($mulai, $selesai),
            'stokMenipis' => Barang::query()->stokMenipis()->orderBy('kode')->get(),
        ]);
    }

    public function ekspor(Request $request, LaporanPenjualan $laporan): StreamedResponse
    {
        [$periode, , $mulai, $selesai] = $this->periode($request);
        $ringkasan = $laporan->hitung($mulai, $selesai);
        $namaBerkas = "laporan-{$periode}-{$mulai->format('Ymd')}-{$selesai->format('Ymd')}.csv";

        return response()->streamDownload(function () use ($ringkasan, $periode, $mulai, $selesai): void {
            $keluaran = fopen('php://output', 'w');
            fwrite($keluaran, "\xEF\xBB\xBF");

            fputcsv($keluaran, ['Laporan '.ucfirst($periode).' Toko Sinar Mart', $mulai->format('d/m/Y').' - '.$selesai->format('d/m/Y')], ';');
            fputcsv($keluaran, [], ';');
            foreach (['Penjualan' => 'penjualan', 'Jumlah transaksi' => 'jumlah_transaksi', 'Diskon' => 'diskon', 'HPP' => 'hpp', 'Laba kotor' => 'laba_kotor', 'Pengembalian retur' => 'pengembalian_retur', 'Kerugian barang rusak' => 'kerugian'] as $label => $kunci) {
                fputcsv($keluaran, [$label, $ringkasan[$kunci]], ';');
            }

            fputcsv($keluaran, [], ';');
            fputcsv($keluaran, ['Metode bayar', 'Total'], ';');
            foreach ($ringkasan['per_metode'] as $metode => $total) {
                fputcsv($keluaran, [$metode, $total], ';');
            }

            fputcsv($keluaran, [], ';');
            fputcsv($keluaran, ['Kode', 'Barang', 'Terjual', 'Penjualan', 'HPP', 'Laba kotor'], ';');
            foreach ($ringkasan['laba_per_barang'] as $barang) {
                fputcsv($keluaran, [$barang->kode, $barang->nama, $barang->terjual, $barang->penjualan, $barang->hpp, $barang->laba], ';');
            }

            fclose($keluaran);
        }, $namaBerkas, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array{0: string, 1: Carbon, 2: Carbon, 3: Carbon}
     */
    private function periode(Request $request): array
    {
        $validated = $request->validate([
            'periode' => ['nullable', 'in:harian,mingguan,bulanan'],
            'tanggal' => ['nullable', 'date'],
        ]);
        $periode = $validated['periode'] ?? 'harian';
        $tanggal = Carbon::parse($validated['tanggal'] ?? today());

        [$mulai, $selesai] = match ($periode) {
            'harian' => [$tanggal->copy()->startOfDay(), $tanggal->copy()->endOfDay()],
            'mingguan' => [$tanggal->copy()->startOfWeek(), $tanggal->copy()->endOfWeek()],
            'bulanan' => [$tanggal->copy()->startOfMonth(), $tanggal->copy()->endOfMonth()],
        };

        return [$periode, $tanggal, $mulai, $selesai];
    }
}
