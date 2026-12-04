<?php

namespace App\Http\Controllers;

use App\Enums\StatusBayar;
use App\Enums\StatusPesanan;
use App\Enums\StatusVerifikasi;
use App\Http\Requests\PenerimaanRequest;
use App\Models\Barang;
use App\Models\JejakPerubahan;
use App\Models\Pemasok;
use App\Models\Penerimaan;
use App\Models\PesananPembelian;
use App\Services\VerifikasiPenerimaan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Pencatatan barang masuk (P2). Status awal "menunggu" dan belum menambah stok.
 */
class PenerimaanController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate(['status' => ['nullable', Rule::enum(StatusVerifikasi::class)]]);

        $daftarPenerimaan = Penerimaan::query()
            ->with(['pemasok', 'pembuat', 'verifikator'])
            ->withSum('detail', 'jumlah_faktur')
            ->withSum('detail', 'jumlah_baik')
            ->withSum('detail', 'jumlah_rusak')
            ->when($validated['status'] ?? null, fn ($query, string $status) => $query->where('status_verifikasi', $status))
            ->latest('tanggal')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('penerimaan.index', ['daftarPenerimaan' => $daftarPenerimaan, 'status' => $validated['status'] ?? null]);
    }

    public function create(Request $request): View
    {
        $validated = $request->validate(['po' => ['nullable', 'integer']]);
        $pesanan = isset($validated['po'])
            ? PesananPembelian::query()->with('detail')->where('status', StatusPesanan::MenungguPenerimaan)->find($validated['po'])
            : null;

        return view('penerimaan.create', [
            'pesanan' => $pesanan,
            'itemAwal' => $pesanan?->detail->map(fn ($detail): array => [
                'kode_barang' => $detail->kode_barang,
                'jumlah_faktur' => $detail->jumlah,
                'jumlah_baik' => $detail->jumlah,
                'jumlah_rusak' => 0,
            ])->all() ?? [[]],
            'daftarPesanan' => PesananPembelian::query()->with('pemasok')->where('status', StatusPesanan::MenungguPenerimaan)->latest('id')->get(),
            'daftarPemasok' => Pemasok::query()->orderBy('nama')->get(),
            'daftarBarang' => Barang::query()->where('aktif', true)->orderBy('nama')->get(),
            'statusBayar' => StatusBayar::cases(),
        ]);
    }

    public function store(PenerimaanRequest $request, VerifikasiPenerimaan $verifikasi): RedirectResponse
    {
        $data = $request->validated();
        $hargaBeli = Barang::query()->whereIn('kode', array_column($data['item'], 'kode_barang'))->pluck('harga_beli', 'kode');
        $data['item'] = array_map(fn (array $item): array => $item + ['harga_beli' => $hargaBeli[$item['kode_barang']]], $data['item']);

        $penerimaan = DB::transaction(function () use ($data, $request): Penerimaan {
            $penerimaan = Penerimaan::create([
                'no_faktur' => $data['no_faktur'],
                'pesanan_pembelian_id' => $data['pesanan_pembelian_id'] ?? null,
                'pemasok_id' => $data['pemasok_id'],
                'tanggal' => $data['tanggal'],
                'status_verifikasi' => StatusVerifikasi::Menunggu,
                'status_bayar' => $data['status_bayar'],
                'jatuh_tempo' => $data['status_bayar'] === StatusBayar::Utang->value
                    ? ($data['jatuh_tempo'] ?? Carbon::parse($data['tanggal'])->addDays(30)->toDateString())
                    : null,
                'dibuat_oleh' => $request->user()->id,
            ]);

            $penerimaan->detail()->createMany($data['item']);

            JejakPerubahan::catat('penerimaan', 'tambah', null, [
                'id' => $penerimaan->id,
                'no_faktur' => $penerimaan->no_faktur,
                'item' => $data['item'],
            ], 'Menunggu verifikasi pemilik');

            return $penerimaan;
        });

        $adaSelisih = collect($data['item'])->contains(fn (array $item): bool => $item['jumlah_rusak'] > 0 || $item['jumlah_baik'] < $item['jumlah_faktur']);

        if (! $adaSelisih) {
            $verifikasi->setujui($penerimaan, null, 'Otomatis: jumlah sesuai faktur, tidak ada barang rusak.');

            return redirect()->route('penerimaan.show', $penerimaan)
                ->with('status', "Faktur {$penerimaan->no_faktur} cocok semua, jadi stok langsung ditambah.");
        }

        return redirect()->route('penerimaan.show', $penerimaan)
            ->with('status', "Faktur {$penerimaan->no_faktur} sudah dicatat. Karena ada yang rusak atau kurang, stok baru ditambah setelah pemilik memutuskan.");
    }

    public function show(Penerimaan $penerimaan): View
    {
        $penerimaan->load(['pemasok', 'pembuat', 'verifikator', 'detail.barang', 'pesananPembelian']);

        return view('penerimaan.show', ['penerimaan' => $penerimaan]);
    }
}
