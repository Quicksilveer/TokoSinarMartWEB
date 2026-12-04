<?php

namespace App\Http\Controllers;

use App\Enums\StatusTransaksi;
use App\Models\JejakPerubahan;
use App\Models\Transaksi;
use App\Services\DeteksiDuplikat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Status transaksi dengan penanda "diduga duplikat". Transaksi tidak bisa diubah/dihapus;
 * pemilik hanya dapat menandai duplikat dengan alasan yang masuk jejak perubahan.
 */
class TransaksiController extends Controller
{
    public function __construct(private DeteksiDuplikat $deteksiDuplikat) {}

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'tanggal' => ['nullable', 'date'],
            'hanya_duplikat' => ['nullable', 'boolean'],
        ]);
        $tanggal = isset($validated['tanggal']) ? Carbon::parse($validated['tanggal']) : null;

        $daftarTransaksi = Transaksi::query()
            ->with(['detail.barang', 'shift.kasir'])
            ->when($tanggal, fn ($query) => $query->whereBetween('waktu', [$tanggal->copy()->startOfDay(), $tanggal->copy()->endOfDay()]))
            ->latest('waktu')
            ->limit(300)
            ->get();

        $tersangka = $this->deteksiDuplikat->temukan($daftarTransaksi);

        if ($request->boolean('hanya_duplikat')) {
            $daftarTransaksi = $daftarTransaksi->filter(
                fn (Transaksi $transaksi): bool => $tersangka->has($transaksi->id) || $transaksi->status === StatusTransaksi::Duplikat,
            );
        }

        return view('transaksi.index', [
            'daftarTransaksi' => $daftarTransaksi,
            'tersangka' => $tersangka,
            'tanggal' => $tanggal,
        ]);
    }

    public function show(Transaksi $transaksi): View
    {
        $transaksi->load(['detail.barang', 'shift.kasir', 'retur']);

        $transaksiSeShift = $transaksi->shift->transaksi()->with('detail')->get();
        $asli = $this->deteksiDuplikat->temukan($transaksiSeShift)->get($transaksi->id);

        return view('transaksi.show', [
            'transaksi' => $transaksi,
            'asli' => $asli,
            'jejak' => JejakPerubahan::query()
                ->with('pengguna')
                ->where('tabel', 'transaksi')
                ->where('nilai_baru->no_transaksi', $transaksi->no_transaksi)
                ->latest('waktu')
                ->get(),
        ]);
    }

    public function tandaiDuplikat(Request $request, Transaksi $transaksi): RedirectResponse
    {
        $validated = $request->validate(['alasan' => ['required', 'string', 'min:10', 'max:500']]);

        if ($transaksi->status === StatusTransaksi::Duplikat) {
            throw ValidationException::withMessages(['alasan' => 'Transaksi ini sudah ditandai dobel.']);
        }

        DB::transaction(function () use ($transaksi, $validated): void {
            $transaksi->update(['status' => StatusTransaksi::Duplikat]);

            JejakPerubahan::catat('transaksi', 'tandai_duplikat',
                ['no_transaksi' => $transaksi->no_transaksi, 'status' => StatusTransaksi::Lunas->value],
                ['no_transaksi' => $transaksi->no_transaksi, 'status' => StatusTransaksi::Duplikat->value],
                $validated['alasan'],
            );
        });

        return redirect()->route('transaksi.show', $transaksi)
            ->with('status', "{$transaksi->no_transaksi} ditandai dobel. Datanya tetap tersimpan.");
    }
}
