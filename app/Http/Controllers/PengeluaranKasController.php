<?php

namespace App\Http\Controllers;

use App\Enums\StatusVerifikasi;
use App\Models\JejakPerubahan;
use App\Models\PengeluaranKas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Keputusan pemilik atas pengeluaran kas laci (Bukti 5).
 */
class PengeluaranKasController extends Controller
{
    public function putuskan(Request $request, PengeluaranKas $pengeluaran): RedirectResponse
    {
        $validated = $request->validate([
            'keputusan' => ['required', Rule::in([StatusVerifikasi::Disetujui->value, StatusVerifikasi::Ditolak->value])],
            'alasan' => ['required', 'string', 'max:255'],
        ]);

        abort_unless($pengeluaran->status === StatusVerifikasi::Menunggu, 422, 'Pengeluaran ini sudah diputuskan.');

        $pengeluaran->update([
            'status' => $validated['keputusan'],
            'diputuskan_oleh' => $request->user()->id,
            'alasan_keputusan' => $validated['alasan'],
        ]);

        JejakPerubahan::catat('pengeluaran_kas', $validated['keputusan'] === 'disetujui' ? 'setujui' : 'tolak',
            ['id' => $pengeluaran->id, 'nominal' => $pengeluaran->nominal, 'status' => StatusVerifikasi::Menunggu->value],
            ['id' => $pengeluaran->id, 'nominal' => $pengeluaran->nominal, 'status' => $validated['keputusan']],
            $validated['alasan'],
        );

        return redirect()->route('shift.show', $pengeluaran->shift_id)->with('status', 'Keputusan koreksi kas sudah disimpan.');
    }
}
