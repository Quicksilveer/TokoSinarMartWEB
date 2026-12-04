<?php

namespace App\Http\Controllers\Pemasok;

use App\Enums\StatusBayar;
use App\Http\Controllers\Controller;
use App\Models\Penerimaan;
use App\Models\PesananPembelian;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman khusus pemasok: pesanan restok, status penerimaan, dan status utang/lunas
 * yang ditujukan ke pemasok itu sendiri. Data pemasok lain selalu ditolak (403).
 */
class PortalPemasokController extends Controller
{
    public function index(Request $request): View
    {
        $pemasokId = $this->pemasokId($request->user());

        $daftarPenerimaan = Penerimaan::query()
            ->with(['detail.barang', 'pesananPembelian'])
            ->where('pemasok_id', $pemasokId)
            ->latest('tanggal')
            ->get();

        return view('pemasok.index', [
            'pemasok' => $request->user()->pemasok,
            'daftarPesanan' => PesananPembelian::query()
                ->withCount('detail')
                ->where('pemasok_id', $pemasokId)
                ->latest('tanggal')
                ->get(),
            'daftarPenerimaan' => $daftarPenerimaan,
            'daftarUtang' => $daftarPenerimaan->where('status_bayar', StatusBayar::Utang)->values(),
        ]);
    }

    public function pesanan(Request $request, PesananPembelian $pesanan): View
    {
        $this->pastikanMilikSendiri($request->user(), $pesanan->pemasok_id);

        return view('pemasok.pesanan', ['pesanan' => $pesanan->load(['detail.barang', 'penerimaan'])]);
    }

    public function penerimaan(Request $request, Penerimaan $penerimaan): View
    {
        $this->pastikanMilikSendiri($request->user(), $penerimaan->pemasok_id);

        return view('pemasok.penerimaan', ['penerimaan' => $penerimaan->load(['detail.barang', 'pesananPembelian'])]);
    }

    private function pemasokId(User $pengguna): int
    {
        abort_unless($pengguna->pemasok_id, 403, 'Akses Ditolak: akun pemasok belum terhubung ke data pemasok.');

        return $pengguna->pemasok_id;
    }

    private function pastikanMilikSendiri(User $pengguna, ?int $pemasokId): void
    {
        abort_unless($pemasokId === $this->pemasokId($pengguna), 403, 'Akses Ditolak: Anda tidak memiliki wewenang untuk membuka modul ini');
    }
}
