<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Services\KelolaShift;
use App\Services\RingkasanShift;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Buka dan tutup shift oleh kasir (P3, P6, aturan 9).
 */
class ShiftKasirController extends Controller
{
    public function __construct(private KelolaShift $kelolaShift) {}

    public function show(Request $request, RingkasanShift $ringkasanShift): View
    {
        $shift = $this->kelolaShift->shiftTerbuka($request->user());

        return view('kasir.shift', [
            'shift' => $shift,
            'ringkasan' => $shift ? $ringkasanShift->hitung($shift) : null,
            'jenisShiftSaranan' => now()->hour < 14 ? 1 : 2,
        ]);
    }

    public function buka(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'jenis_shift' => ['required', 'integer', 'in:1,2'],
            'modal_awal' => ['required', 'integer', 'min:0', 'max:100000000'],
        ]);

        $this->kelolaShift->buka($request->user(), (int) $validated['jenis_shift'], (int) $validated['modal_awal']);

        return redirect()->route('kasir.transaksi.create')->with('status', 'Shift '.$validated['jenis_shift'].' dibuka dengan modal awal Rp'.number_format($validated['modal_awal'], 0, ',', '.').'.');
    }

    public function tutup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'uang_fisik' => ['required', 'integer', 'min:0', 'max:100000000'],
            'pengeluaran' => ['nullable', 'array'],
            'pengeluaran.*.nominal' => ['nullable', 'required_with:pengeluaran.*.keperluan', 'integer', 'min:1'],
            'pengeluaran.*.keperluan' => ['nullable', 'required_with:pengeluaran.*.nominal', 'string', 'max:255'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $shift = $this->kelolaShift->shiftTerbuka($request->user());
        abort_unless($shift, 404, 'Tidak ada shift terbuka.');

        $daftarPengeluaran = collect($validated['pengeluaran'] ?? [])
            ->filter(fn (array $pengeluaran): bool => filled($pengeluaran['nominal'] ?? null))
            ->map(fn (array $pengeluaran): array => ['nominal' => (int) $pengeluaran['nominal'], 'keperluan' => $pengeluaran['keperluan']])
            ->values()
            ->all();

        $shift = $this->kelolaShift->tutup($shift, (int) $validated['uang_fisik'], $daftarPengeluaran, $validated['catatan'] ?? null);

        return redirect()->route('dashboard')->with('status', 'Shift sudah ditutup. Selisih kas: '.($shift->selisih < 0 ? '-' : '').'Rp'.number_format(abs($shift->selisih), 0, ',', '.').'.');
    }
}
