<?php

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Enums\StatusVerifikasi;
use App\Models\Barang;
use App\Models\Penerimaan;
use App\Models\Retur;
use App\Models\Shift;
use App\Models\Transaksi;
use App\Services\DeteksiDuplikat;
use App\Services\LaporanPenjualan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, LaporanPenjualan $laporan, DeteksiDuplikat $deteksiDuplikat): View|RedirectResponse
    {
        $pengguna = $request->user();

        if ($pengguna->peran === Peran::Pemasok) {
            return redirect()->route('pemasok.beranda');
        }

        if ($pengguna->peran === Peran::Kasir) {
            return view('dashboard.kasir', [
                'shiftTerbuka' => $pengguna->shift()->whereNull('waktu_tutup')->first(),
                'daftarShift' => $pengguna->shift()->latest('waktu_buka')->limit(10)->get(),
            ]);
        }

        $stokMenipis = Barang::query()->stokMenipis()->orderByRaw('stok - stok_minimum')->get();
        $penerimaanMenunggu = Penerimaan::query()
            ->with(['pemasok', 'detail.barang'])
            ->where('status_verifikasi', StatusVerifikasi::Menunggu)
            ->latest('tanggal')
            ->get();

        if ($pengguna->peran === Peran::AdminGudang) {
            return view('dashboard.admin', [
                'stokMenipis' => $stokMenipis,
                'penerimaanMenunggu' => $penerimaanMenunggu,
                'jumlahBarangAktif' => Barang::query()->where('aktif', true)->count(),
            ]);
        }

        $validated = $request->validate(['tanggal' => ['nullable', 'date']]);
        $tanggal = Carbon::parse($validated['tanggal'] ?? today());

        $transaksiHariIni = Transaksi::query()
            ->with('detail')
            ->whereBetween('waktu', [$tanggal->copy()->startOfDay(), $tanggal->copy()->endOfDay()])
            ->get();

        return view('dashboard.pemilik', [
            'tanggal' => $tanggal,
            'ringkasan' => $laporan->hitung($tanggal->copy()->startOfDay(), $tanggal->copy()->endOfDay()),
            'stokMenipis' => $stokMenipis,
            'penerimaanMenunggu' => $penerimaanMenunggu,
            'jumlahDugaanDuplikat' => $deteksiDuplikat->temukan($transaksiHariIni)->count(),
            'jumlahReturMenunggu' => Retur::query()->where('status', StatusVerifikasi::Menunggu)->count(),
            'shiftBerselisih' => Shift::query()->with('kasir')->whereNotNull('selisih')->where('selisih', '!=', 0)->latest('waktu_tutup')->limit(5)->get(),
            'tanggalTransaksiTerakhir' => Transaksi::query()->max('waktu'),
        ]);
    }
}
