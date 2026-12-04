<?php

namespace App\Services;

use App\Enums\StatusPesanan;
use App\Enums\StatusVerifikasi;
use App\Models\Barang;
use App\Models\JejakPerubahan;
use App\Models\Kerugian;
use App\Models\Penerimaan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Verifikasi penerimaan barang oleh pemilik (Tugas 4).
 * Disetujui: stok bertambah sebesar jumlah baik, jumlah rusak dicatat sebagai kerugian.
 */
class VerifikasiPenerimaan
{
    public const array KEPUTUSAN_SELISIH = [
        'retur' => 'Retur ke pemasok',
        'klaim' => 'Klaim ke pemasok',
        'terima_sebagian' => 'Terima sebagian',
    ];

    /**
     * @param  User|null  $pemilik  null bila disetujui otomatis karena tidak ada selisih
     * @param  string|null  $keputusan  salah satu kunci KEPUTUSAN_SELISIH untuk barang rusak/kurang
     */
    public function setujui(Penerimaan $penerimaan, ?User $pemilik, ?string $catatan = null, ?string $keputusan = null): void
    {
        $labelKeputusan = self::KEPUTUSAN_SELISIH[$keputusan] ?? 'Klaim ke pemasok';
        $catatan = $keputusan ? trim($labelKeputusan.'. '.$catatan, ' .').'.' : $catatan;

        DB::transaction(function () use ($penerimaan, $pemilik, $catatan, $labelKeputusan): void {
            $penerimaan = Penerimaan::query()->with('pemasok')->lockForUpdate()->findOrFail($penerimaan->id);
            $this->pastikanMasihMenunggu($penerimaan);

            foreach ($penerimaan->detail()->get() as $detail) {
                $barang = Barang::query()->lockForUpdate()->findOrFail($detail->kode_barang);
                $stokLama = $barang->stok;

                if ($detail->jumlah_baik > 0) {
                    $barang->increment('stok', $detail->jumlah_baik);

                    JejakPerubahan::catat('barang', 'tambah_stok_penerimaan',
                        ['kode' => $barang->kode, 'stok' => $stokLama],
                        ['kode' => $barang->kode, 'stok' => $barang->stok],
                        "Penerimaan faktur {$penerimaan->no_faktur} disetujui: +{$detail->jumlah_baik} baik",
                    );
                }

                if ($detail->jumlah_rusak > 0) {
                    Kerugian::create([
                        'tanggal' => now()->toDateString(),
                        'kode_barang' => $barang->kode,
                        'jumlah' => $detail->jumlah_rusak,
                        'nilai' => $detail->jumlah_rusak * ($detail->harga_beli ?? $barang->harga_beli),
                        'sumber' => 'penerimaan',
                        'referensi_id' => $penerimaan->id,
                        'keterangan' => "{$labelKeputusan} ({$penerimaan->pemasok->nama}): rusak saat penerimaan faktur {$penerimaan->no_faktur}".($detail->catatan ? ": {$detail->catatan}" : ''),
                    ]);
                }
            }

            $this->ubahStatus($penerimaan, StatusVerifikasi::Disetujui, $pemilik, $catatan);

            if ($penerimaan->pesanan_pembelian_id) {
                $penerimaan->pesananPembelian()->update(['status' => StatusPesanan::Diterima]);
            }
        });
    }

    public function tolak(Penerimaan $penerimaan, User $pemilik, string $alasan): void
    {
        DB::transaction(function () use ($penerimaan, $pemilik, $alasan): void {
            $penerimaan = Penerimaan::query()->lockForUpdate()->findOrFail($penerimaan->id);
            $this->pastikanMasihMenunggu($penerimaan);

            $this->ubahStatus($penerimaan, StatusVerifikasi::Ditolak, $pemilik, $alasan);
        });
    }

    private function pastikanMasihMenunggu(Penerimaan $penerimaan): void
    {
        if (! $penerimaan->isMenunggu()) {
            throw ValidationException::withMessages([
                'penerimaan' => 'Barang masuk ini sudah diputuskan sebelumnya.',
            ]);
        }
    }

    private function ubahStatus(Penerimaan $penerimaan, StatusVerifikasi $status, ?User $pemilik, ?string $catatan): void
    {
        $statusLama = $penerimaan->status_verifikasi->value;

        $penerimaan->update([
            'status_verifikasi' => $status,
            'diverifikasi_oleh' => $pemilik?->id,
            'diverifikasi_pada' => now(),
            'catatan_verifikasi' => $catatan,
        ]);

        JejakPerubahan::catat('penerimaan', 'verifikasi',
            ['id' => $penerimaan->id, 'status_verifikasi' => $statusLama],
            ['id' => $penerimaan->id, 'status_verifikasi' => $status->value],
            $catatan,
        );
    }
}
