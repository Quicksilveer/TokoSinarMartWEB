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

    /**
     * Satu struk bisa diretur beberapa barang sekaligus; tiap barang jadi satu nota retur.
     */
    public function store(Request $request, PengajuanRetur $pengajuanRetur): RedirectResponse
    {
        $validated = $request->validate([
            'no_transaksi' => ['required', 'string', 'max:30'],
            'tindakan' => ['required', 'in:uang_kembali,tukar_barang'],
            'barang' => ['required', 'array', 'min:1'],
            'barang.*.kode_barang' => ['required', 'string', 'max:30'],
            'barang.*.jumlah' => ['nullable', 'integer', 'min:0'],
            'barang.*.alasan' => ['required', 'in:rusak,kedaluwarsa,salah_beli'],
            'barang.*.keterangan' => ['nullable', 'string', 'max:200'],
            'barang.*.layak_jual' => ['required', 'boolean'],
        ], [
            'no_transaksi.required' => 'Retur butuh nomor transaksi yang ada di struk.',
        ]);

        $label = ['rusak' => 'Rusak', 'kedaluwarsa' => 'Kedaluwarsa', 'salah_beli' => 'Salah beli'];

        $daftarBarang = collect($validated['barang'])
            ->filter(fn (array $baris): bool => (int) ($baris['jumlah'] ?? 0) > 0)
            ->map(fn (array $baris): array => [
                'kode_barang' => $baris['kode_barang'],
                'jumlah' => (int) $baris['jumlah'],
                'alasan' => trim($label[$baris['alasan']].(filled($baris['keterangan'] ?? null) ? ': '.$baris['keterangan'] : '')),
                'layak_jual' => (bool) $baris['layak_jual'],
            ])
            ->values()
            ->all();

        if ($daftarBarang === []) {
            return back()->withInput()->withErrors(['barang' => 'Isi jumlah retur minimal untuk satu barang.']);
        }

        $daftarRetur = $pengajuanRetur->ajukanBanyak(
            $validated['no_transaksi'],
            $validated['tindakan'],
            $daftarBarang,
            $request->user()->id,
        );

        $nomor = $daftarRetur->pluck('no_retur')->implode(', ');

        return redirect()->route('kasir.retur.index')->with('status', "Retur {$nomor} ({$daftarRetur->count()} barang) sudah dikirim ke pemilik untuk disetujui.");
    }
}
