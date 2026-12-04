<?php

namespace App\Http\Controllers;

use App\Models\Penerimaan;
use App\Services\VerifikasiPenerimaan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Verifikasi penerimaan barang oleh pemilik (Tugas 4).
 */
class VerifikasiPenerimaanController extends Controller
{
    public function __construct(private VerifikasiPenerimaan $verifikasi) {}

    public function setujui(Request $request, Penerimaan $penerimaan): RedirectResponse
    {
        $validated = $request->validate([
            'keputusan' => ['nullable', 'in:'.implode(',', array_keys(VerifikasiPenerimaan::KEPUTUSAN_SELISIH))],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $this->verifikasi->setujui($penerimaan, $request->user(), $validated['catatan'] ?? null, $validated['keputusan'] ?? null);

        return redirect()->route('penerimaan.show', $penerimaan)
            ->with('status', 'Barang masuk sudah disetujui. Barang bagus masuk stok, yang rusak dicatat di daftar barang rusak.');
    }

    public function tolak(Request $request, Penerimaan $penerimaan): RedirectResponse
    {
        $validated = $request->validate(['alasan' => ['required', 'string', 'max:500']]);

        $this->verifikasi->tolak($penerimaan, $request->user(), $validated['alasan']);

        return redirect()->route('penerimaan.show', $penerimaan)->with('status', 'Barang masuk ditolak, stok tidak berubah.');
    }
}
