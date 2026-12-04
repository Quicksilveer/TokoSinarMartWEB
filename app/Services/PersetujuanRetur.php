<?php

namespace App\Services;

use App\Enums\StatusVerifikasi;
use App\Models\Barang;
use App\Models\JejakPerubahan;
use App\Models\Kerugian;
use App\Models\Retur;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Persetujuan retur oleh pemilik (P5). Barang layak jual kembali ke stok,
 * barang rusak tidak menambah stok dan dicatat sebagai kerugian.
 */
class PersetujuanRetur
{
    public function setujui(Retur $retur, User $pemilik, bool $layakJual, ?string $catatan = null): void
    {
        DB::transaction(function () use ($retur, $pemilik, $layakJual, $catatan): void {
            $retur = Retur::query()->with('transaksi')->lockForUpdate()->findOrFail($retur->id);
            $this->pastikanMasihMenunggu($retur);

            if (! $retur->masihDalamBatasWaktu()) {
                throw ValidationException::withMessages([
                    'retur' => 'Retur melewati batas '.Retur::BATAS_HARI.' hari setelah pembelian.',
                ]);
            }

            $barang = Barang::query()->lockForUpdate()->findOrFail($retur->kode_barang);

            if ($layakJual) {
                $stokLama = $barang->stok;
                $barang->increment('stok', $retur->jumlah);

                JejakPerubahan::catat('barang', 'tambah_stok_retur',
                    ['kode' => $barang->kode, 'stok' => $stokLama],
                    ['kode' => $barang->kode, 'stok' => $barang->stok],
                    "Retur {$retur->no_retur} layak jual",
                );
            } else {
                Kerugian::create([
                    'tanggal' => now()->toDateString(),
                    'kode_barang' => $barang->kode,
                    'jumlah' => $retur->jumlah,
                    'nilai' => $retur->jumlah * $barang->harga_beli,
                    'sumber' => 'retur',
                    'referensi_id' => $retur->id,
                    'keterangan' => "Retur {$retur->no_retur} tidak layak jual: {$retur->alasan}",
                ]);
            }

            if ($retur->tindakan === 'tukar_barang') {
                $barang->refresh();

                if ($barang->stok < $retur->jumlah) {
                    throw ValidationException::withMessages([
                        'retur' => "Stok {$barang->nama} tidak cukup untuk barang pengganti (sisa {$barang->stok}).",
                    ]);
                }

                $stokLama = $barang->stok;
                $barang->decrement('stok', $retur->jumlah);

                JejakPerubahan::catat('barang', 'kurangi_stok_tukar_retur',
                    ['kode' => $barang->kode, 'stok' => $stokLama],
                    ['kode' => $barang->kode, 'stok' => $barang->stok],
                    "Barang pengganti retur {$retur->no_retur}",
                );
            }

            if ($retur->tindakan === 'uang_kembali' && $retur->nilai_pengembalian > 0 && $retur->diajukan_oleh) {
                $shiftKasir = $this->shiftUntukPengembalian($retur);

                $shiftKasir->pengeluaranKas()->create([
                    'nominal' => $retur->nilai_pengembalian,
                    'keperluan' => "Uang kembali retur {$retur->no_retur}",
                    'status' => StatusVerifikasi::Disetujui,
                    'diputuskan_oleh' => $pemilik->id,
                    'alasan_keputusan' => 'Retur disetujui pemilik',
                ]);
            }

            $retur->update([
                'status' => StatusVerifikasi::Disetujui,
                'layak_jual' => $layakJual,
                'disetujui_oleh' => $pemilik->id,
                'disetujui_pada' => now(),
            ]);

            JejakPerubahan::catat('retur', 'setujui',
                ['no_retur' => $retur->no_retur, 'status' => StatusVerifikasi::Menunggu->value],
                ['no_retur' => $retur->no_retur, 'status' => StatusVerifikasi::Disetujui->value, 'layak_jual' => $layakJual, 'nilai_pengembalian' => $retur->nilai_pengembalian],
                $catatan,
            );
        });
    }

    /**
     * Setujui sekaligus semua retur yang masih menunggu dari struk yang sama, memakai kondisi
     * barang yang dicatat kasir. Semua berhasil atau semua batal.
     */
    public function setujuiSemuaDariStruk(Retur $retur, User $pemilik, ?string $catatan = null): int
    {
        return DB::transaction(function () use ($retur, $pemilik, $catatan): int {
            $daftarRetur = Retur::query()
                ->where('transaksi_id', $retur->transaksi_id)
                ->where('status', StatusVerifikasi::Menunggu)
                ->get();

            $daftarRetur->each(fn (Retur $item) => $this->setujui($item, $pemilik, $item->layak_jual, $catatan));

            return $daftarRetur->count();
        });
    }

    public function tolak(Retur $retur, User $pemilik, string $alasan): void
    {
        DB::transaction(function () use ($retur, $pemilik, $alasan): void {
            $retur = Retur::query()->lockForUpdate()->findOrFail($retur->id);
            $this->pastikanMasihMenunggu($retur);

            $retur->update([
                'status' => StatusVerifikasi::Ditolak,
                'disetujui_oleh' => $pemilik->id,
                'disetujui_pada' => now(),
            ]);

            JejakPerubahan::catat('retur', 'tolak',
                ['no_retur' => $retur->no_retur, 'status' => StatusVerifikasi::Menunggu->value],
                ['no_retur' => $retur->no_retur, 'status' => StatusVerifikasi::Ditolak->value],
                $alasan,
            );
        });
    }

    /**
     * Uang kembali dibayar dari laci yang sedang dipakai: shift kasir pengaju jika masih buka,
     * kalau tidak, shift kasir lain yang sedang buka. Tanpa shift buka, persetujuan ditolak
     * agar pengembalian uang tidak hilang dari catatan kas.
     */
    private function shiftUntukPengembalian(Retur $retur): Shift
    {
        $shiftBuka = Shift::query()->whereNull('waktu_tutup')->latest('waktu_buka');

        $shift = (clone $shiftBuka)->where('kasir_id', $retur->diajukan_oleh)->first() ?? $shiftBuka->first();

        if (! $shift) {
            throw ValidationException::withMessages([
                'retur' => 'Tidak ada shift kasir yang sedang buka. Uang kembali harus dicatat sebagai kas keluar, jadi buka shift dulu sebelum menyetujui retur ini.',
            ]);
        }

        return $shift;
    }

    private function pastikanMasihMenunggu(Retur $retur): void
    {
        if (! $retur->isMenunggu()) {
            throw ValidationException::withMessages([
                'retur' => 'Retur ini sudah diputuskan sebelumnya.',
            ]);
        }
    }
}
