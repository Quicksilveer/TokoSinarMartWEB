<?php

namespace App\Http\Controllers;

use App\Http\Requests\BarangRequest;
use App\Models\Barang;
use App\Models\JejakPerubahan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * CRUD barang (P1). Barang tidak dihapus, hanya dinonaktifkan.
 */
class BarangController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:aktif,nonaktif,semua'],
        ]);
        $status = $validated['status'] ?? 'aktif';

        $daftarBarang = Barang::query()
            ->when($validated['cari'] ?? null, fn ($query, string $cari) => $query->where(
                fn ($query) => $query->where('kode', 'like', "%{$cari}%")->orWhere('nama', 'like', "%{$cari}%"),
            ))
            ->when($status !== 'semua', fn ($query) => $query->where('aktif', $status === 'aktif'))
            ->orderBy('kode')
            ->paginate(20)
            ->withQueryString();

        return view('barang.index', ['daftarBarang' => $daftarBarang, 'status' => $status]);
    }

    public function create(): View
    {
        return view('barang.form', ['barang' => new Barang(['aktif' => true])]);
    }

    public function store(BarangRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['harga_jual'] ??= $data['harga_beli'];
        $data['stok_minimum'] ??= 0;
        $data['harga_di_bawah_beli_disetujui'] = (bool) ($data['harga_di_bawah_beli_disetujui'] ?? false);

        $barang = DB::transaction(function () use ($data): Barang {
            $barang = Barang::create($data + ['aktif' => true]);
            JejakPerubahan::catat('barang', 'tambah', null, $barang->only(array_keys($data)));

            return $barang;
        });

        return redirect()->route('barang.index')->with('status', "Barang {$barang->kode} ({$barang->nama}) sudah ditambahkan.");
    }

    public function edit(Barang $barang): View
    {
        return view('barang.form', ['barang' => $barang]);
    }

    public function update(BarangRequest $request, Barang $barang): RedirectResponse
    {
        $data = $request->validated();

        if ($request->user()->isPemilik()) {
            $data['harga_di_bawah_beli_disetujui'] = $request->boolean('harga_di_bawah_beli_disetujui');
        }

        DB::transaction(function () use ($barang, $data, $request): void {
            $barang->fill($data);
            $perubahan = $barang->getDirty();

            if ($perubahan === []) {
                return;
            }

            $adaTriggerHarga = in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);

            if ($adaTriggerHarga) {
                DB::statement('SET @pengguna_id = ?, @alasan_ubah = ?', [$request->user()->id, $request->input('alasan')]);
            }

            $barang->save();

            /* Di MySQL perubahan harga sudah dicatat trigger tg_barang_au, jadi tidak dicatat dua kali. */
            if ($adaTriggerHarga) {
                $perubahan = array_diff_key($perubahan, array_flip(['harga_beli', 'harga_jual']));
            }

            if ($perubahan === []) {
                return;
            }

            $nilaiLama = array_intersect_key($barang->getOriginal(), $perubahan);

            JejakPerubahan::catat('barang', 'ubah', ['kode' => $barang->kode] + $nilaiLama, ['kode' => $barang->kode] + $perubahan, $request->input('alasan'));
        });

        return redirect()->route('barang.index')->with('status', "Perubahan barang {$barang->kode} sudah disimpan.");
    }

    public function ubahStatus(Request $request, Barang $barang): RedirectResponse
    {
        $validated = $request->validate([
            'aktif' => ['required', 'boolean'],
            'alasan' => ['required', 'string', 'max:255'],
        ]);
        $aktif = (bool) $validated['aktif'];

        DB::transaction(function () use ($barang, $aktif, $validated): void {
            $statusLama = $barang->aktif;
            $barang->update(['aktif' => $aktif]);

            JejakPerubahan::catat('barang', $aktif ? 'aktifkan' : 'nonaktifkan',
                ['kode' => $barang->kode, 'aktif' => $statusLama],
                ['kode' => $barang->kode, 'aktif' => $aktif],
                $validated['alasan'],
            );
        });

        return back()->with('status', "Barang {$barang->kode} ".($aktif ? 'diaktifkan kembali.' : 'dinonaktifkan.'));
    }
}
