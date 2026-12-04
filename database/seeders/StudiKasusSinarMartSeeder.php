<?php

namespace Database\Seeders;

use App\Enums\MetodeBayar;
use App\Enums\Peran;
use App\Enums\StatusBayar;
use App\Enums\StatusPesanan;
use App\Enums\StatusTransaksi;
use App\Enums\StatusVerifikasi;
use App\Models\Barang;
use App\Models\Pemasok;
use App\Models\Penerimaan;
use App\Models\PesananPembelian;
use App\Models\Retur;
use App\Models\Shift;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Data uji sesuai bagian B "Rancangan Basis Data dan Data Uji" serta Bukti Kejadian 1–5.
 */
class StudiKasusSinarMartSeeder extends Seeder
{
    public function run(): void
    {
        User::create(['nama' => 'Pemilik Sinar Mart', 'username' => 'owner', 'password_hash' => 'password', 'peran' => Peran::Pemilik, 'aktif' => true]);
        $admin = User::create(['nama' => 'Admin Gudang', 'username' => 'gudang1', 'password_hash' => 'password', 'peran' => Peran::AdminGudang, 'aktif' => true]);
        $rina = User::create(['nama' => 'Rina', 'username' => 'kasir1', 'password_hash' => 'password', 'peran' => Peran::Kasir, 'aktif' => true]);

        $this->buatBarang();
        $pemasok = $this->buatPemasok();

        /* Bukti 1, 2, 5: shift Rina sudah ditutup dan terkunci. */
        $shift = Shift::create([
            'kasir_id' => $rina->id,
            'jenis_shift' => 1,
            'waktu_buka' => '2026-12-05 07:00:00',
            'waktu_tutup' => '2026-12-05 14:00:00',
            'modal_awal' => 200_000,
            'uang_fisik' => 308_050,
            'selisih' => 308_050 - (200_000 + 113_050 + 113_050),
            'terkunci' => true,
            'catatan_klarifikasi' => 'Catatan kasir: "ambil Rp5.000" — tanpa waktu, tujuan, atau persetujuan pemilik. Perlu klarifikasi.',
        ]);
        $shift->pengeluaranKas()->create([
            'nominal' => 5_000,
            'keperluan' => 'ambil Rp5.000 (tanpa waktu, tujuan, dan persetujuan pemilik)',
            'status' => StatusVerifikasi::Menunggu,
        ]);

        $trx7 = $this->buatTransaksiStruk($shift, 'TRX-20261205-0007', '2026-12-05 09:41:12', (string) Str::uuid());
        $this->buatTransaksiStruk($shift, 'TRX-20261205-0008', '2026-12-05 09:42:05', null);

        /* Bukti 3: PO 24 botol air mineral; faktur 24 botol, 22 baik dan 2 penyok, menunggu verifikasi. */
        $pesanan = PesananPembelian::create([
            'no_po' => 'PO-20261203-0001',
            'pemasok_id' => $pemasok->id,
            'tanggal' => '2026-12-03',
            'status' => StatusPesanan::MenungguPenerimaan,
            'dibuat_oleh' => $admin->id,
        ]);
        $pesanan->detail()->create(['kode_barang' => 'B004', 'jumlah' => 24]);

        $penerimaan = Penerimaan::create([
            'no_faktur' => 'FKT-TS-2026-1205',
            'pesanan_pembelian_id' => $pesanan->id,
            'pemasok_id' => $pemasok->id,
            'tanggal' => '2026-12-05',
            'status_verifikasi' => StatusVerifikasi::Menunggu,
            'status_bayar' => StatusBayar::Utang,
            'jatuh_tempo' => '2026-12-19',
            'dibuat_oleh' => $admin->id,
        ]);
        $penerimaan->detail()->create([
            'kode_barang' => 'B004',
            'jumlah_faktur' => 24,
            'jumlah_baik' => 22,
            'jumlah_rusak' => 2,
            'harga_beli' => 2_000,
            'catatan' => '2 botol penyok',
        ]);

        /* Bukti 4: retur 1 teh botol bocor dari TRX-0007, esok harinya, menunggu persetujuan. */
        Retur::create([
            'no_retur' => 'RTR-20261206-0001',
            'transaksi_id' => $trx7->id,
            'kode_barang' => 'B003',
            'jumlah' => 1,
            'alasan' => 'Botol bocor',
            'tindakan' => 'uang_kembali',
            'layak_jual' => false,
            'nilai_pengembalian' => 4_750,
            'status' => StatusVerifikasi::Menunggu,
            'created_at' => Carbon::parse('2026-12-06 10:15:00'),
        ]);

        /* Akun pemasok1 & pemasok2 (khusus website). */
        $this->call(DataPendukungWebSeeder::class);
    }

    private function buatBarang(): void
    {
        $daftarBarang = [
            ['B001', 'Beras 5 kg', 'Sembako', 'karung', 62_000, 68_000, 40, 10],
            ['B002', 'Minyak 1 L', 'Sembako', 'botol', 16_000, 18_000, 60, 15],
            ['B003', 'Teh Botol', 'Minuman', 'botol', 3_800, 5_000, 120, 24],
            ['B004', 'Air Mineral 600 ml', 'Minuman', 'botol', 2_000, 3_000, 10, 24],
            ['B005', 'Gula 1 kg', 'Sembako', 'bungkus', 14_000, 16_000, 8, 12],
        ];

        foreach ($daftarBarang as [$kode, $nama, $kategori, $satuan, $hargaBeli, $hargaJual, $stok, $stokMinimum]) {
            Barang::create([
                'kode' => $kode,
                'nama' => $nama,
                'kategori' => $kategori,
                'satuan' => $satuan,
                'harga_beli' => $hargaBeli,
                'harga_jual' => $hargaJual,
                'stok' => $stok,
                'stok_minimum' => $stokMinimum,
                'aktif' => true,
            ]);
        }
    }

    private function buatPemasok(): Pemasok
    {
        $airMineral = Pemasok::create(['nama' => 'CV Tirta Segar', 'kontak' => '0812-1111-2222']);

        foreach ([
            'UD Sembako Makmur', 'PT Snack Nusantara', 'CV Beras Lumbung Jaya', 'PT Minyak Sawit Sejahtera',
            'UD Gula Manis', 'CV Minuman Segar Abadi', 'PT Teh Wangi Nusantara', 'UD Sabun Bersih',
            'CV Rumah Tangga Sentosa', 'PT Mie Instan Kita', 'UD Telur & Bumbu Dapur',
        ] as $indeks => $nama) {
            Pemasok::create(['nama' => $nama, 'kontak' => '0815-'.str_pad((string) ($indeks + 1), 4, '0', STR_PAD_LEFT).'-0000']);
        }

        return $airMineral;
    }

    /**
     * Isi struk Bukti 1: subtotal Rp119.000, diskon 5%, tunai Rp120.000.
     */
    private function buatTransaksiStruk(Shift $shift, string $noTransaksi, string $waktu, ?string $kunciIdempoten): Transaksi
    {
        $transaksi = Transaksi::create([
            'no_transaksi' => $noTransaksi,
            'kunci_idempoten' => $kunciIdempoten,
            'shift_id' => $shift->id,
            'waktu' => $waktu,
            'subtotal' => 119_000,
            'diskon' => 5_950,
            'total' => 113_050,
            'metode_bayar' => MetodeBayar::Tunai,
            'nominal_bayar' => 120_000,
            'kembalian' => 6_950,
            'status' => StatusTransaksi::Lunas,
        ]);

        $transaksi->detail()->createMany([
            ['kode_barang' => 'B001', 'jumlah' => 1, 'harga_satuan' => 68_000, 'harga_beli' => 62_000],
            ['kode_barang' => 'B002', 'jumlah' => 2, 'harga_satuan' => 18_000, 'harga_beli' => 16_000],
            ['kode_barang' => 'B003', 'jumlah' => 3, 'harga_satuan' => 5_000, 'harga_beli' => 3_800],
        ]);

        return $transaksi;
    }
}
