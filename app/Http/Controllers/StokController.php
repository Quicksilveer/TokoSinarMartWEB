<?php

namespace App\Http\Controllers;

use App\Enums\StatusVerifikasi;
use App\Models\Barang;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Daftar stok dengan peringatan stok menipis (aturan 8) dan jumlah barang
 * yang masih menunggu verifikasi penerimaan, agar daftar pesan ulang tidak keliru.
 */
class StokController extends Controller
{
    public function index(Request $request): View
    {
        $hanyaMenipis = $request->boolean('menipis');

        $daftarBarang = Barang::query()
            ->where('aktif', true)
            ->when($hanyaMenipis, fn ($query) => $query->stokMenipis())
            ->withSum(['detailPenerimaan as menunggu_verifikasi' => fn ($query) => $query->whereHas(
                'penerimaan',
                fn ($query) => $query->where('status_verifikasi', StatusVerifikasi::Menunggu),
            )], 'jumlah_baik')
            ->orderByRaw('CASE WHEN stok < stok_minimum THEN 0 ELSE 1 END')
            ->orderBy('kode')
            ->get();

        return view('stok.index', [
            'daftarBarang' => $daftarBarang,
            'hanyaMenipis' => $hanyaMenipis,
            'jumlahMenipis' => Barang::query()->stokMenipis()->count(),
        ]);
    }
}
