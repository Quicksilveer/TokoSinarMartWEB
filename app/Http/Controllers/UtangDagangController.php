<?php

namespace App\Http\Controllers;

use App\Enums\StatusBayar;
use App\Enums\StatusVerifikasi;
use App\Models\JejakPerubahan;
use App\Models\Penerimaan;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Kartu utang dagang per pemasok (P2): penerimaan yang dibayar dengan utang beserta jatuh temponya.
 */
class UtangDagangController extends Controller
{
    public function index(): View
    {
        $daftarUtang = Penerimaan::query()
            ->with(['pemasok', 'detail.barang'])
            ->where('status_bayar', StatusBayar::Utang)
            ->where('status_verifikasi', '!=', StatusVerifikasi::Ditolak)
            ->orderByRaw('dibayar_pada IS NOT NULL')
            ->orderBy('jatuh_tempo')
            ->get();

        return view('utang.index', [
            'perPemasok' => $daftarUtang->groupBy(fn (Penerimaan $penerimaan): string => $penerimaan->pemasok->nama),
        ]);
    }

    public function lunasi(Penerimaan $penerimaan): RedirectResponse
    {
        abort_unless($penerimaan->status_bayar === StatusBayar::Utang && $penerimaan->dibayar_pada === null, 422, 'Utang ini sudah lunas.');

        $penerimaan->update(['dibayar_pada' => now()]);
        JejakPerubahan::catat('penerimaan', 'pelunasan_utang', ['no_faktur' => $penerimaan->no_faktur, 'dibayar_pada' => null], ['no_faktur' => $penerimaan->no_faktur, 'dibayar_pada' => now()->toDateTimeString()]);

        return back()->with('status', "Utang faktur {$penerimaan->no_faktur} sudah lunas.");
    }
}
