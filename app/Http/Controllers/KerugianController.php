<?php

namespace App\Http\Controllers;

use App\Models\Kerugian;
use Illuminate\View\View;

/**
 * Daftar retur ke pemasok (barang rusak saat penerimaan) dan kerugian dari retur pelanggan.
 */
class KerugianController extends Controller
{
    public function index(): View
    {
        $daftarKerugian = Kerugian::query()->with('barang')->latest('tanggal')->latest('id')->get();

        return view('kerugian.index', [
            'returPemasok' => $daftarKerugian->where('sumber', 'penerimaan'),
            'kerugianRetur' => $daftarKerugian->where('sumber', 'retur'),
        ]);
    }
}
