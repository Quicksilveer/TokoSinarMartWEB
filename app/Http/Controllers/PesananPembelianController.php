<?php

namespace App\Http\Controllers;

use App\Enums\StatusPesanan;
use App\Models\Barang;
use App\Models\JejakPerubahan;
use App\Models\Pemasok;
use App\Models\PesananPembelian;
use App\Services\NomorOtomatis;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Pesanan pembelian (PO) ke pemasok berdasarkan daftar stok menipis (P2).
 */
class PesananPembelianController extends Controller
{
    public function index(): View
    {
        return view('pesanan.index', [
            'daftarPesanan' => PesananPembelian::query()
                ->with(['pemasok', 'pembuat'])
                ->withSum('detail', 'jumlah')
                ->latest('tanggal')
                ->latest('id')
                ->paginate(20),
        ]);
    }

    public function create(): View
    {
        $stokMenipis = Barang::query()->stokMenipis()->orderBy('nama')->get();

        return view('pesanan.create', [
            'daftarPemasok' => Pemasok::query()->orderBy('nama')->get(),
            'daftarBarang' => Barang::query()->where('aktif', true)->orderBy('nama')->get(),
            'itemAwal' => $stokMenipis->map(fn (Barang $barang): array => [
                'kode_barang' => $barang->kode,
                'jumlah' => max(1, $barang->stok_minimum * 2 - $barang->stok),
            ])->values()->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pemasok_id' => ['required', 'integer', Rule::exists('pemasok', 'id')],
            'catatan' => ['nullable', 'string', 'max:255'],
            'item' => ['required', 'array', 'min:1'],
            'item.*.kode_barang' => ['required', 'distinct', Rule::exists('barang', 'kode')->where('aktif', true)],
            'item.*.jumlah' => ['required', 'integer', 'min:1', 'max:100000'],
        ], [], ['pemasok_id' => 'pemasok', 'item.*.kode_barang' => 'barang', 'item.*.jumlah' => 'jumlah pesanan']);

        $pesanan = DB::transaction(function () use ($validated, $request): PesananPembelian {
            $pesanan = PesananPembelian::create([
                'no_po' => NomorOtomatis::berikutnya('PO', 'pesanan_pembelian', 'no_po'),
                'pemasok_id' => $validated['pemasok_id'],
                'tanggal' => today(),
                'status' => StatusPesanan::MenungguPenerimaan,
                'catatan' => $validated['catatan'] ?? null,
                'dibuat_oleh' => $request->user()->id,
            ]);
            $pesanan->detail()->createMany($validated['item']);

            JejakPerubahan::catat('pesanan_pembelian', 'tambah', null, ['no_po' => $pesanan->no_po, 'item' => $validated['item']]);

            return $pesanan;
        });

        return redirect()->route('pesanan.show', $pesanan)->with('status', "Pesanan {$pesanan->no_po} sudah dibuat dan menunggu barang datang.");
    }

    public function show(PesananPembelian $pesanan): View
    {
        $pesanan->load(['pemasok', 'pembuat', 'detail.barang', 'penerimaan']);

        return view('pesanan.show', ['pesanan' => $pesanan]);
    }

    public function batalkan(Request $request, PesananPembelian $pesanan): RedirectResponse
    {
        $validated = $request->validate(['alasan' => ['required', 'string', 'max:255']]);

        abort_unless($pesanan->status === StatusPesanan::MenungguPenerimaan, 422, 'PO ini tidak dapat dibatalkan.');

        $pesanan->update(['status' => StatusPesanan::Dibatalkan]);
        JejakPerubahan::catat('pesanan_pembelian', 'batalkan', ['no_po' => $pesanan->no_po, 'status' => StatusPesanan::MenungguPenerimaan->value], ['no_po' => $pesanan->no_po, 'status' => StatusPesanan::Dibatalkan->value], $validated['alasan']);

        return redirect()->route('pesanan.show', $pesanan)->with('status', "PO {$pesanan->no_po} dibatalkan.");
    }
}
