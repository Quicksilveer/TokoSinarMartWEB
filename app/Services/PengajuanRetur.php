<?php

namespace App\Services;

use App\Enums\StatusTransaksi;
use App\Enums\StatusVerifikasi;
use App\Models\Retur;
use App\Models\Transaksi;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pengajuan retur oleh kasir (P5, aturan 7). Retur wajib menyertakan nomor transaksi
 * (struk) dan maksimal 2 hari setelah pembelian; hasilnya menunggu persetujuan pemilik.
 */
class PengajuanRetur
{
    /**
     * Retur beberapa barang dari satu struk sekaligus. Semua berhasil atau semua batal.
     *
     * @param  list<array{kode_barang: string, jumlah: int, alasan: string, layak_jual: bool}>  $daftarBarang
     * @return Collection<int, Retur>
     */
    public function ajukanBanyak(string $noTransaksi, string $tindakan, array $daftarBarang, ?int $diajukanOleh = null): Collection
    {
        return DB::transaction(fn (): Collection => collect($daftarBarang)->map(fn (array $barang): Retur => $this->ajukan([
            'no_transaksi' => $noTransaksi,
            'kode_barang' => $barang['kode_barang'],
            'jumlah' => $barang['jumlah'],
            'alasan' => $barang['alasan'],
            'tindakan' => $tindakan,
            'layak_jual' => $barang['layak_jual'],
            'diajukan_oleh' => $diajukanOleh,
        ])));
    }

    /**
     * @param  array{no_transaksi: string, kode_barang: string, jumlah: int, alasan: string, tindakan: string, layak_jual: bool, diajukan_oleh?: int}  $data
     */
    public function ajukan(array $data): Retur
    {
        return DB::transaction(function () use ($data): Retur {
            $transaksi = Transaksi::query()->with(['detail', 'retur'])->firstWhere('no_transaksi', $data['no_transaksi']);

            if (! $transaksi || $transaksi->status !== StatusTransaksi::Lunas) {
                throw ValidationException::withMessages(['no_transaksi' => 'Nomor struk tidak ditemukan atau tidak sah.']);
            }

            if (now()->greaterThan($transaksi->waktu->copy()->addDays(Retur::BATAS_HARI)->endOfDay())) {
                throw ValidationException::withMessages(['no_transaksi' => 'Retur tidak bisa diterima karena sudah lewat '.Retur::BATAS_HARI.' hari dari tanggal beli ('.$transaksi->waktu->format('d/m/Y').').']);
            }

            $detail = $transaksi->detail->firstWhere('kode_barang', $data['kode_barang']);

            if (! $detail) {
                throw ValidationException::withMessages(['kode_barang' => 'Barang ini tidak ada di struk tersebut.']);
            }

            $sudahDiretur = $transaksi->retur
                ->where('kode_barang', $data['kode_barang'])
                ->where('status', '!=', StatusVerifikasi::Ditolak)
                ->sum('jumlah');

            if ($data['jumlah'] > $detail->jumlah - $sudahDiretur) {
                throw ValidationException::withMessages(['jumlah' => 'Jumlah retur lebih banyak dari yang dibeli (yang masih bisa diretur: '.($detail->jumlah - $sudahDiretur).').']);
            }

            return Retur::create([
                'no_retur' => NomorOtomatis::berikutnya('RTR', 'retur', 'no_retur'),
                'transaksi_id' => $transaksi->id,
                'kode_barang' => $data['kode_barang'],
                'jumlah' => $data['jumlah'],
                'alasan' => $data['alasan'],
                'tindakan' => $data['tindakan'],
                'layak_jual' => $data['layak_jual'],
                'nilai_pengembalian' => $data['tindakan'] === 'uang_kembali'
                    ? (int) round($detail->harga_satuan * $data['jumlah'] * $transaksi->total / $transaksi->subtotal)
                    : 0,
                'status' => StatusVerifikasi::Menunggu,
                'diajukan_oleh' => $data['diajukan_oleh'] ?? null,
            ]);
        });
    }
}
