<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Retur;
use App\Models\Transaksi;
use App\Services\PengajuanRetur;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pengajuan retur oleh kasir; keputusan ada di pemilik (P5).
 */
class ReturKasirController extends Controller
{
    public function index(): View
    {
        return view('kasir.retur-index', [
            'daftarRetur' => Retur::query()->with(['transaksi', 'barang'])->latest()->paginate(20),
        ]);
    }

    public function create(Request $request): View
    {
        $validated = $request->validate(['no_transaksi' => ['nullable', 'string', 'max:30']]);

        $transaksi = filled($validated['no_transaksi'] ?? null)
            ? Transaksi::query()->with('detail.barang')->firstWhere('no_transaksi', $validated['no_transaksi'])
            : null;

        return view('kasir.retur-create', [
            'noTransaksi' => $validated['no_transaksi'] ?? null,
            'transaksi' => $transaksi,
        ]);
    }

    public function store(Request $request, PengajuanRetur $pengajuanRetur): RedirectResponse
    {
        $validated = $request->validate([
            'no_transaksi' => ['required', 'string', 'max:30'],
            'kode_barang' => ['required', 'string', 'max:30'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'alasan' => ['required', 'in:rusak,kedaluwarsa,salah_beli'],
            'keterangan' => ['nullable', 'string', 'max:200'],
            'tindakan' => ['required', 'in:uang_kembali,tukar_barang'],
            'layak_jual' => ['required', 'boolean'],
        ], [
            'no_transaksi.required' => 'Retur butuh nomor transaksi yang ada di struk.',
        ]);

        $label = ['rusak' => 'Rusak', 'kedaluwarsa' => 'Kedaluwarsa', 'salah_beli' => 'Salah beli'][$validated['alasan']];

        $retur = $pengajuanRetur->ajukan([
            'no_transaksi' => $validated['no_transaksi'],
            'kode_barang' => $validated['kode_barang'],
            'jumlah' => (int) $validated['jumlah'],
            'alasan' => trim($label.(filled($validated['keterangan'] ?? null) ? ': '.$validated['keterangan'] : '')),
            'tindakan' => $validated['tindakan'],
            'layak_jual' => (bool) $validated['layak_jual'],
            'diajukan_oleh' => $request->user()->id,
        ]);

        return redirect()->route('kasir.retur.index')->with('status', "Retur {$retur->no_retur} sudah dikirim ke pemilik untuk disetujui.");
    }
}
