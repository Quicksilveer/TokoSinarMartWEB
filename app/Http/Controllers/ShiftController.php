<?php

namespace App\Http\Controllers;

use App\Models\Shift;
use App\Services\RingkasanShift;
use Illuminate\View\View;

/**
 * Ringkasan tutup shift untuk pemilik (P6). Rekap shift terkunci bersifat baca-saja.
 */
class ShiftController extends Controller
{
    public function index(): View
    {
        return view('shift.index', [
            'daftarShift' => Shift::query()->with('kasir')->withCount('transaksi')->latest('waktu_buka')->paginate(20),
        ]);
    }

    public function show(Shift $shift, RingkasanShift $ringkasanShift): View
    {
        $shift->load(['kasir', 'pengeluaranKas.pemutus', 'transaksi' => fn ($query) => $query->orderBy('waktu')]);

        return view('shift.show', [
            'shift' => $shift,
            'ringkasan' => $ringkasanShift->hitung($shift),
        ]);
    }
}
