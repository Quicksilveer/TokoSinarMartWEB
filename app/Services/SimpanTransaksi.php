<?php

namespace App\Services;

use App\Enums\MetodeBayar;
use App\Enums\StatusTransaksi;
use App\Models\Barang;
use App\Models\Shift;
use App\Models\Transaksi;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Menyimpan transaksi penjualan dari kasir web maupun sinkronisasi aplikasi desktop.
 *
 * - Aturan 2: stok harus mencukupi.
 * - Aturan 3: diskon 5% otomatis untuk belanja di atas Rp100.000.
 * - Aturan 4: tunai kurang dari total ditolak; kelebihan menjadi kembalian.
 * - Aturan 5: nomor transaksi otomatis dan berurutan per hari.
 * - Bukti 2: kunci idempoten mencegah transaksi tersimpan dua kali saat kiriman diulang.
 */
class SimpanTransaksi
{
    public const int BATAS_DISKON = 100_000;

    public const int PERSEN_DISKON = 5;

    private ?bool $adaTriggerStok = null;

    /**
     * @param  list<array{kode_barang: string, jumlah: int}>  $daftarItem
     * @return array{transaksi: Transaksi, baru: bool}
     */
    public function simpan(
        Shift $shift,
        array $daftarItem,
        MetodeBayar $metodeBayar,
        int $nominalBayar,
        string $kunciIdempoten,
        ?string $referensiBayar = null,
        ?CarbonInterface $waktu = null,
        int $diskonKhusus = 0,
        ?string $noTransaksi = null,
    ): array {
        $sudahAda = Transaksi::query()->firstWhere('kunci_idempoten', $kunciIdempoten);

        if ($sudahAda) {
            return ['transaksi' => $sudahAda, 'baru' => false];
        }

        if (! $shift->isTerbuka()) {
            throw ValidationException::withMessages(['shift' => 'Shift sudah ditutup. Buka shift baru untuk jualan lagi.']);
        }

        try {
            $transaksi = DB::transaction(fn (): Transaksi => $this->buat($shift, $this->gabungkanItem($daftarItem), $metodeBayar, $nominalBayar, $kunciIdempoten, $referensiBayar, $waktu ?? now(), $diskonKhusus, $noTransaksi));
        } catch (UniqueConstraintViolationException) {
            $transaksi = Transaksi::query()->where('kunci_idempoten', $kunciIdempoten)->firstOrFail();

            return ['transaksi' => $transaksi, 'baru' => false];
        }

        return ['transaksi' => $transaksi, 'baru' => true];
    }

    /**
     * Hitung diskon otomatis (aturan 3). Contoh: subtotal Rp119.000 → diskon Rp5.950.
     */
    public static function hitungDiskon(int $subtotal): int
    {
        return $subtotal > self::BATAS_DISKON ? (int) round($subtotal * self::PERSEN_DISKON / 100) : 0;
    }

    /**
     * @param  array<string, int>  $jumlahPerBarang
     */
    private function buat(Shift $shift, array $jumlahPerBarang, MetodeBayar $metodeBayar, int $nominalBayar, string $kunciIdempoten, ?string $referensiBayar, CarbonInterface $waktu, int $diskonKhusus = 0, ?string $noTransaksi = null): Transaksi
    {
        $daftarBarang = Barang::query()->lockForUpdate()->whereIn('kode', array_keys($jumlahPerBarang))->get()->keyBy('kode');
        $galat = [];

        foreach ($jumlahPerBarang as $kode => $jumlah) {
            $barang = $daftarBarang->get($kode);

            if (! $barang || ! $barang->aktif) {
                $galat[] = "Barang {$kode} tidak ditemukan atau sudah nonaktif.";
            } elseif ($jumlah > $barang->stok) {
                $galat[] = "Jumlah melebihi stok yang tersedia: {$barang->nama} (diminta {$jumlah}, stok {$barang->stok}).";
            }
        }

        if ($galat !== []) {
            throw ValidationException::withMessages(['item' => $galat]);
        }

        $subtotal = collect($jumlahPerBarang)->sum(fn (int $jumlah, string $kode): int => $jumlah * $daftarBarang[$kode]->harga_jual);
        $diskon = min($subtotal, self::hitungDiskon($subtotal) + max(0, $diskonKhusus));
        $total = $subtotal - $diskon;

        if ($metodeBayar === MetodeBayar::Tunai) {
            if ($nominalBayar < $total) {
                throw ValidationException::withMessages(['nominal_bayar' => 'Uang tunainya kurang dari total belanja (Rp'.number_format($total, 0, ',', '.').').']);
            }
        } else {
            if (blank($referensiBayar)) {
                throw ValidationException::withMessages(['referensi_bayar' => 'Isi nomor referensi QRIS atau transfer dari bukti bayar.']);
            }

            $nominalBayar = $total;
        }

        $transaksi = Transaksi::create([
            'no_transaksi' => $noTransaksi ?? NomorOtomatis::berikutnya('TRX', 'transaksi', 'no_transaksi', $waktu),
            'kunci_idempoten' => $kunciIdempoten,
            'shift_id' => $shift->id,
            'waktu' => $waktu,
            'subtotal' => $subtotal,
            'diskon' => $diskon,
            'total' => $total,
            'metode_bayar' => $metodeBayar,
            'nominal_bayar' => $nominalBayar,
            'referensi_bayar' => $metodeBayar === MetodeBayar::Tunai ? null : $referensiBayar,
            'kembalian' => $nominalBayar - $total,
            'status' => StatusTransaksi::Lunas,
        ]);

        foreach ($jumlahPerBarang as $kode => $jumlah) {
            $barang = $daftarBarang[$kode];

            $transaksi->detail()->create([
                'kode_barang' => $kode,
                'jumlah' => $jumlah,
                'harga_satuan' => $barang->harga_jual,
                'harga_beli' => $barang->harga_beli,
            ]);

            if (! $this->stokDikurangiTrigger()) {
                $barang->decrement('stok', $jumlah);
            }
        }

        return $transaksi;
    }

    /**
     * Database bersama aplikasi desktop memiliki trigger `tg_detail_transaksi_ai` yang
     * mengurangi stok setiap kali rincian transaksi disimpan; stok tidak boleh dikurangi dua kali.
     */
    private function stokDikurangiTrigger(): bool
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return false;
        }

        return $this->adaTriggerStok ??= DB::table('information_schema.triggers')
            ->where('trigger_schema', DB::getDatabaseName())
            ->where('trigger_name', 'tg_detail_transaksi_ai')
            ->exists();
    }

    /**
     * @param  list<array{kode_barang: string, jumlah: int}>  $daftarItem
     * @return array<string, int>
     */
    private function gabungkanItem(array $daftarItem): array
    {
        $hasil = [];

        foreach ($daftarItem as $item) {
            $hasil[$item['kode_barang']] = ($hasil[$item['kode_barang']] ?? 0) + (int) $item['jumlah'];
        }

        return $hasil;
    }
}
