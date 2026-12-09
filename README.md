# Toko Sinar Mart: aplikasi web kasir, gudang, dan pemilik

Aplikasi web untuk Toko Sinar Mart (usaha fiktif). Isinya: data barang dan harga, stok, pesanan ke pemasok, barang masuk, utang ke pemasok, jualan di kasir, retur, tutup shift, dan laporan. Menu yang muncul tergantung peran: pemilik, admin gudang, atau kasir.

- **Framework:** Laravel 13 (PHP 8.3+), pola MVC, Blade template, Tailwind CSS 4
- **Basis data:** MySQL/MariaDB XAMPP, database `sinar_mart`, dipakai **bersama aplikasi kasir desktop**. Uji otomatis memakai SQLite in-memory.
- **Pengujian:** Pest, 82 kasus uji otomatis, dipetakan ke Lembar UAT kolom *Website (Pemweb 2)*

---

## 1. Cara instalasi (XAMPP MySQL)

Nyalakan **MySQL** di XAMPP Control Panel. Database `sinar_mart` (tabel, trigger, dan prosedur aplikasi desktop) harus sudah ada.

```bash
composer install
cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate
php artisan migrate           # hanya MENAMBAH tabel/kolom yang dibutuhkan web
php artisan db:seed           # menambah akun UAT + 12 pemasok (aman diulang)
npm install
npm run build
php artisan serve             # buka http://localhost:8000
```

Isi `.env` untuk XAMPP: `DB_CONNECTION=mysql`, `DB_DATABASE=sinar_mart`, `DB_USERNAME=root`, `DB_PASSWORD=` (kosong), `DB_COLLATION=utf8mb4_general_ci`, `DB_LINDUNGI=true`. Untuk pengembangan, jalankan `composer run dev` (server + Vite).

### Database bersama aplikasi desktop

- **Migrasi hanya menambah.** Tabel milik desktop (`pengguna`, `barang`, `pemasok`, `penerimaan`, `detail_penerimaan`, `shift`, `transaksi`, `detail_transaksi`, `retur`, `jejak_perubahan`) tidak dibuat ulang. Kolom yang belum ada ditambahkan sebagai kolom opsional (timestamps, `referensi_bayar`, `jenis_shift`, `nilai_pengembalian`, dan lain-lain). Tabel baru: `pesanan_pembelian`, `detail_pesanan_pembelian`, `kerugian`, `pengeluaran_kas`, serta tabel Laravel (`sessions`, `cache`, `jobs`, `migrations`).
- **Trigger dan prosedur desktop tetap dipakai.** Stok penjualan dikurangi oleh trigger `tg_detail_transaksi_ai`; web tidak mengurangi stok dua kali. Trigger `tg_transaksi_bu` dan `tg_transaksi_bd` tetap mengunci transaksi lunas. Status duplikat memakai nilai desktop `diduga_duplikat`, dan tindakan retur memakai `uang_kembali`.
- **Password.** Akun desktop (SHA-256) bisa login di web dengan password yang sama, dan hash-nya tidak diubah. Akun buatan web memakai bcrypt.
- **Perlindungan.** Dengan `DB_LINDUNGI=true`, perintah `migrate:fresh`, `migrate:refresh`, `migrate:reset`, dan `db:wipe` **diblokir** agar data desktop tidak terhapus.
- **Cadangan.** Salinan database sebelum disesuaikan ada di `database/backup/sinar_mart_sebelum_web_20261204.sql` (termasuk trigger dan prosedur). Pulihkan dengan `mysql -u root < database/backup/sinar_mart_sebelum_web_20261204.sql`.

**Instalasi baru tanpa database desktop:** buat database kosong `sinar_mart`, set `DB_LINDUNGI=false`, lalu jalankan `php artisan migrate --seed`. Hasilnya tabel lengkap beserta data uji studi kasus.

**Ekspor basis data:** gunakan phpMyAdmin → `sinar_mart` → Export, atau `C:\xampp\mysql\bin\mysqldump -u root --routines --triggers sinar_mart > sinar_mart.sql`.

## 2. Akun uji

| Peran | Username | Password | Asal |
|---|---|---|---|
| Pemilik (Owner) | `owner` | `password` | akun UAT dari web |
| Admin Gudang | `gudang1` | `password` | akun UAT dari web |
| Kasir | `kasir1` | `password` | akun UAT dari web |
| Pemilik | `pemilik` | password aplikasi desktop | akun desktop |
| Kasir (Rina) | `rina` | password aplikasi desktop | akun desktop |
| Admin Gudang | `admin_gudang` | password aplikasi desktop | akun desktop |
| Pemasok (CV Tirta Makmur) | `pemasok1` | `password` | akun web, khusus website |
| Pemasok (UD Sembako Makmur) | `pemasok2` | `password` | akun web, untuk uji pembatasan antarpemasok |

> Data kejadian bertanggal **5-6 Desember 2026**. Di dashboard owner, pilih tanggal `2026-12-05`, atau klik tautan "lihat tanggal transaksi terakhir".

## 3. Matriks peran-fitur (aturan bisnis 10)

| Fitur | Pemilik | Admin Gudang | Kasir | Pemasok |
|---|:---:|:---:|:---:|:---:|
| Login / logout | ✔ | ✔ | ✔ | ✔ |
| Buka / tutup shift, transaksi penjualan, cetak struk |, | ✘ | ✔ | ✘ |
| Ajukan retur pelanggan (dengan struk, ≤ 2 hari) |, | ✘ | ✔ | ✘ |
| Tambah / ubah / nonaktifkan barang | ✔ | ✔ | ✘ | ✘ |
| Menetapkan harga jual & stok minimum, menyetujui harga jual < beli | ✔ | ✘ | ✘ | ✘ |
| Stok + peringatan stok menipis | ✔ | ✔ | ✘ | ✘ |
| Pesanan pembelian (PO), penerimaan barang, utang dagang, retur pemasok | ✔ | ✔ | ✘ | ✘ |
| Verifikasi penerimaan (setujui/tolak) | ✔ | ✘ | ✘ | ✘ |
| Status transaksi & tandai duplikat | ✔ | ✘ | ✘ | ✘ |
| Persetujuan retur & pengeluaran kas | ✔ | ✘ | ✘ | ✘ |
| Ringkasan tutup shift, laporan & laba kotor, jejak perubahan | ✔ | ✘ | ✘ | ✘ |
| Lihat pesanan restok, status penerimaan, dan utang/lunas **milik sendiri** (`/pemasok`) | ✘ | ✘ | ✘ | ✔ |

Hak akses diterapkan oleh middleware `peran` (`app/Http/Middleware/PastikanPeran.php`). Jika akses ditolak, muncul halaman **403** dengan pesan *"Akses Ditolak: Anda tidak memiliki wewenang untuk membuka modul ini"*.

## 4. Daftar halaman / rute

| URL | Fungsi | Peran |
|---|---|---|
| `/login`, `/logout` | Masuk / keluar | semua |
| `/dashboard` | Dashboard sesuai peran | semua |
| `/kasir/shift` | Buka shift (Shift 1/2 + modal), tutup shift (uang fisik, pengeluaran kas) | kasir |
| `/kasir/transaksi/baru` | Layar kasir: pindai/cari barang, ubah jumlah, batal item, bayar | kasir |
| `/kasir/transaksi`, `/kasir/transaksi/{id}/struk` | Riwayat transaksi & cetak ulang struk | kasir (struk juga pemilik) |
| `/kasir/retur`, `/kasir/retur/baru` | Pengajuan retur pelanggan | kasir |
| `/barang`, `/barang/create`, `/barang/{kode}/edit`, `PATCH /barang/{kode}/status` | CRUD barang (nonaktifkan, bukan hapus) | pemilik, gudang |
| `/stok` | Daftar stok & peringatan | pemilik, gudang |
| `/pesanan`, `/pesanan/create`, `/pesanan/{id}` | Pesanan pembelian (PO) | pemilik, gudang |
| `/penerimaan`, `/penerimaan/create`, `/penerimaan/{id}` | Penerimaan barang | pemilik, gudang |
| `POST /penerimaan/{id}/setujui` · `/tolak` | Verifikasi penerimaan | pemilik |
| `/utang-dagang` | Kartu utang dagang per pemasok | pemilik, gudang |
| `/retur-pemasok` | Daftar retur ke pemasok & kerugian | pemilik, gudang |
| `/transaksi`, `/transaksi/{id}` | Status transaksi + tandai duplikat | pemilik |
| `/retur`, `/retur/{id}` | Persetujuan retur | pemilik |
| `/shift`, `/shift/{id}` | Ringkasan tutup shift + persetujuan pengeluaran kas | pemilik |
| `/laporan`, `/laporan/ekspor` | Laporan harian/mingguan/bulanan, cetak & CSV | pemilik |
| `/jejak-perubahan` | Audit perubahan data | pemilik |
| `POST /api/sinkron/transaksi` | Sinkronisasi transaksi aplikasi desktop (HTTP Basic) | kasir |

Rute untuk menghapus barang dan menghapus atau mengubah transaksi sengaja **tidak dibuat**.

### API sinkronisasi (offline-to-online)

```http
POST /api/sinkron/transaksi
Authorization: Basic base64(kasir1:password)
Content-Type: application/json

{ "kunci_idempoten": "desktop-rina-0101", "waktu": "<tanggal dan jam sekarang, contoh 2026-12-09 09:41:00>",
  "item": [{"kode_barang": "B001", "jumlah": 1}, {"kode_barang": "B002", "jumlah": 2}, {"kode_barang": "B003", "jumlah": 3}],
  "metode_bayar": "tunai", "nominal_bayar": 120000 }
```

Syarat: `kasir1` harus punya shift yang sedang buka (buka dulu di `/kasir/shift`), dan `waktu` tidak boleh di masa depan. Pakai kunci baru untuk tiap transaksi; kunci `desktop-rina-0007` sudah terpakai oleh data contoh.

Kiriman pertama dibalas `201` (`sudah_ada: false`). Kiriman ulang dengan kunci yang sama dibalas `200` (`sudah_ada: true`), dan transaksi **tidak** tersimpan dua kali (Bukti 2).

## 5. Skema basis data (ERD)

```mermaid
erDiagram
    pengguna ||--o{ shift : "kasir_id"
    pengguna ||--o{ penerimaan : "dibuat_oleh / diverifikasi_oleh"
    pengguna ||--o{ jejak_perubahan : "pengguna_id"
    pemasok ||--o{ pesanan_pembelian : ""
    pesanan_pembelian ||--|{ detail_pesanan_pembelian : ""
    pesanan_pembelian ||--o{ penerimaan : ""
    pemasok ||--o{ penerimaan : ""
    penerimaan ||--|{ detail_penerimaan : ""
    shift ||--o{ transaksi : ""
    shift ||--o{ pengeluaran_kas : ""
    transaksi ||--|{ detail_transaksi : ""
    transaksi ||--o{ retur : ""
    barang ||--o{ detail_pesanan_pembelian : "kode_barang"
    barang ||--o{ detail_penerimaan : "kode_barang"
    barang ||--o{ detail_transaksi : "kode_barang"
    barang ||--o{ retur : "kode_barang"
    barang ||--o{ kerugian : "kode_barang"

    pengguna {
        bigint id PK
        string nama
        string username UK
        string password_hash
        string peran
        bool aktif
    }
    barang {
        string kode PK
        string nama
        string kategori
        string satuan
        int harga_beli
        int harga_jual
        int stok
        int stok_minimum
        bool aktif
    }
    pemasok {
        bigint id PK
        string nama
        string kontak
    }
    pesanan_pembelian {
        bigint id PK
        string no_po UK
        bigint pemasok_id FK
        date tanggal
        string status
    }
    detail_pesanan_pembelian {
        bigint id PK
        bigint pesanan_pembelian_id FK
        string kode_barang FK
        int jumlah
    }
    penerimaan {
        bigint id PK
        string no_faktur
        bigint pesanan_pembelian_id FK
        bigint pemasok_id FK
        date tanggal
        string status_verifikasi
        string status_bayar
        date jatuh_tempo
        datetime dibayar_pada
        bigint dibuat_oleh FK
        bigint diverifikasi_oleh FK
    }
    detail_penerimaan {
        bigint id PK
        bigint penerimaan_id FK
        string kode_barang FK
        int jumlah_faktur
        int jumlah_baik
        int jumlah_rusak
        int harga_beli
        string catatan
    }
    shift {
        bigint id PK
        bigint kasir_id FK
        int jenis_shift
        datetime waktu_buka
        datetime waktu_tutup
        int modal_awal
        int uang_fisik
        int selisih
        bool terkunci
        text catatan_klarifikasi
    }
    pengeluaran_kas {
        bigint id PK
        bigint shift_id FK
        int nominal
        string keperluan
        string status
        bigint diputuskan_oleh FK
    }
    transaksi {
        bigint id PK
        string no_transaksi UK
        string kunci_idempoten UK
        bigint shift_id FK
        datetime waktu
        int subtotal
        int diskon
        int total
        string metode_bayar
        int nominal_bayar
        string referensi_bayar
        int kembalian
        string status
    }
    detail_transaksi {
        bigint id PK
        bigint transaksi_id FK
        string kode_barang FK
        int jumlah
        int harga_satuan
        int harga_beli
    }
    retur {
        bigint id PK
        string no_retur UK
        bigint transaksi_id FK
        string kode_barang FK
        int jumlah
        string alasan
        string tindakan
        bool layak_jual
        int nilai_pengembalian
        string status
        bigint disetujui_oleh FK
    }
    jejak_perubahan {
        bigint id PK
        datetime waktu
        bigint pengguna_id FK
        string tabel
        string aksi
        json nilai_lama
        json nilai_baru
        text alasan
    }
    kerugian {
        bigint id PK
        date tanggal
        string kode_barang FK
        int jumlah
        int nilai
        string sumber
        bigint referensi_id
    }
```

Tambahan di luar rancangan soal: `pesanan_pembelian` (+ detail), `pengeluaran_kas`, `kerugian`, `transaksi.referensi_bayar`, `shift.jenis_shift`, `detail_penerimaan.harga_beli`, `penerimaan.dibayar_pada` / `pesanan_pembelian_id`, `retur.nilai_pengembalian`, dan `barang.harga_di_bawah_beli_disetujui`. Semua ditambahkan untuk memenuhi skenario UAT.

## 6. Kesesuaian dengan diagram draw.io

Aplikasi mengikuti `Use_Case_Diagram_Pemodelan.drawio.xml` (use case dan diagram aktivitas).

| Use case / aktivitas | Di aplikasi |
|---|---|
| Login, menu sesuai peran | `/login`, menu samping dikelompokkan per peran |
| Buka shift (tolak kalau masih ada shift terbuka) | `/kasir/shift` |
| Transaksi penjualan, include Pembayaran | `/kasir/transaksi/baru`: scan atau cari barang, cek stok, diskon 5%, bayar tunai/QRIS/transfer, cetak struk |
| Beri diskon khusus (extend, Pemilik) | Bagian "Diskon khusus" di layar jualan, harus diisi username dan password pemilik |
| Kirim ulang transaksi (extend) | `POST /api/sinkron/transaksi`: kunci unik mencegah data dobel, nomor TRX dari kasir dipakai apa adanya |
| Kelola data barang, atur harga jual & stok minimum | `/barang` (pemilik yang mengatur harga jual dan stok minimum) |
| Pesan barang ke pemasok | `/pesanan`, terisi otomatis dari stok menipis |
| Terima barang dari pemasok | `/penerimaan/create`: kalau cocok dengan faktur dan tidak ada yang rusak, stok langsung ditambah |
| Putuskan selisih penerimaan (extend, Pemilik) | Di halaman barang masuk: pilih retur ke pemasok, klaim, atau terima sebagian |
| Retur barang, include Setujui retur | Kasir mengajukan di `/kasir/retur/baru` (struk wajib, maksimal 2 hari), pemilik memutuskan di `/retur`. Uang kembali dicatat sebagai kas keluar di shift kasir |
| Tutup shift, extend Setujui koreksi kas | Kasir mengisi uang di laci dan koreksi kas. Rekap shift dikunci, koreksinya disetujui atau ditolak pemilik di `/shift/{id}` |
| Lihat laporan | `/laporan`: penjualan, barang paling laku, stok menipis, untung, bisa dicetak dan diekspor CSV |

## 7. Analisis bukti kejadian

| Bukti | Temuan di aplikasi |
|---|---|
| 1 Transaksi | Diskon 5% otomatis: 119.000 → diskon 5.950 → total 113.050; tunai 120.000 → kembalian 6.950. |
| 2 Transaksi ganda | TRX-0008 terdeteksi *diduga duplikat* dari TRX-0007 (rincian dan total sama, ±1 menit, kasir sama, tanpa kunci idempoten). Pencegahan: `kunci_idempoten` unik pada kasir web dan API sinkronisasi. |
| 3 Penerimaan | PO-20261203-0001 berisi 24 air mineral. Faktur: 22 baik, 2 penyok, status menunggu. Setelah disetujui owner: stok 10 → 32, 2 botol masuk daftar retur pemasok, PO menjadi Diterima. |
| 4 Retur | RTR-20261206-0001: Teh Botol bocor, masih ≤ 2 hari, pengembalian Rp4.750 (setelah diskon 5%). Tidak layak jual, jadi stok tetap dan kerugian Rp3.800 dicatat. |
| 5 Tutup shift | Selisih menurut sistem −Rp118.050. Tanpa duplikat: −Rp5.000. Pengeluaran "ambil Rp5.000" menunggu klarifikasi owner; setelah disetujui, kas cocok (selisih Rp0). |

## 8. Pemetaan Lembar UAT (kolom Website / Pemweb 2)

Semua skenario diuji otomatis dengan `php artisan test`. Berkas uji ada di `tests/Feature/`.

| UAT | Skenario | Cara uji di web | Berkas uji |
|---|---|---|---|
| 1 | Login kasir1 | Login `kasir1` → hanya menu shift, transaksi, retur | UatSinarMartTest |
| 2 | Login gudang1 | Login `gudang1` → barang, stok, PO; laporan & kasir 403 | UatSinarMartTest, HakAksesTest |
| 3 | Login owner | Login `owner` → semua menu | UatSinarMartTest, HakAksesTest |
| 4 | Proteksi URL kasir | Kasir buka `/barang` atau `/laporan` → "Akses Ditolak…" | UatSinarMartTest |
| 5 | Barang baru 8991001 Biskuit Roma | Gudang tambah barang | UatSinarMartTest |
| 6 | Barcode ganda | Simpan ulang 8991001 → "Kode barcode sudah digunakan" | UatSinarMartTest |
| 7 | Harga jual 5.500 vs 7.500, stok min 10 | Owner ubah barang | UatSinarMartTest, BarangTest |
| 8 | Ubah harga & nonaktifkan | Harga lama di transaksi tetap; barang nonaktif hilang dari kasir | UatSinarMartTest, BarangTest |
| 9 | Peringatan stok menipis | `/stok?menipis=1` (stok ≤ minimum) | UatSinarMartTest, BarangTest |
| 10 | Buat PO | `/pesanan/create` → PO-YYYYMMDD-0001, Menunggu Penerimaan | UatSinarMartTest |
| 11 | Penerimaan 22 baik + 2 penyok | Status menunggu, stok belum bertambah | UatSinarMartTest, PenerimaanTest |
| 12 | Verifikasi owner | Stok +22, 2 botol ke retur pemasok, PO diterima | UatSinarMartTest, PenerimaanTest |
| 13 | Tunai / utang 30 hari | Jatuh tempo otomatis +30 hari, tampil di kartu utang | UatSinarMartTest |
| 14 | Buka shift Rp200.000, tolak shift kedua | `/kasir/shift` | UatSinarMartTest |
| 15-16 | Pindai/cari barang, ubah qty, batal item | Layar kasir (keranjang dihitung ulang; stok dipotong saat simpan) | UatSinarMartTest |
| 17 | Melebihi stok | "Jumlah melebihi stok yang tersedia" | UatSinarMartTest |
| 18 | Nomor TRX berurutan | TRX-20261205-0009 setelah 0007, 0008 | UatSinarMartTest |
| 19 | Diskon 5% Bukti 1 | Total 113.050, tanpa input diskon manual | UatSinarMartTest |
| 20 | Tunai 100.000 vs 120.000 | Ditolak / kembalian 6.950 + struk | UatSinarMartTest |
| 21 | QRIS / transfer | Referensi wajib, status Lunas | UatSinarMartTest |
| 22 | Transaksi lunas terkunci | Tidak ada tombol/rute ubah & hapus | TransaksiDuplikatTest |
| 23 | Sinkronisasi idempoten | Kirim 2× kunci sama → tersimpan sekali (web & API) | UatSinarMartTest |
| 24 | Retur ≤ 2 hari & wajib struk | Hari ke-1 diterima; hari ke-3 / tanpa struk ditolak | UatSinarMartTest |
| 25 | Retur Teh Botol bocor | Disetujui owner, stok tetap, dicatat kerugian | ReturTest |
| 26 | Tutup shift & rekonsiliasi | Rekap, selisih, terkunci; pengeluaran Rp5.000 diputuskan owner | UatSinarMartTest, TutupShiftTest |
| 27 | Laporan berkala | Omzet, metode bayar, grafik terlaris, cetak & ekspor CSV | UatSinarMartTest |
| 28 | Laba kotor per barang | Tabel laba per barang, khusus owner | UatSinarMartTest |

Bukti tangkapan layar: jalankan aplikasi, lakukan langkah di kolom "Cara uji", lalu simpan tangkapan layarnya ke folder `docs/bukti/`.

## 9. Struktur kode utama

```
app/Enums/                    Peran, StatusVerifikasi, StatusTransaksi, StatusPesanan, MetodeBayar, StatusBayar
app/Http/Controllers/         Barang, Stok, PesananPembelian, Penerimaan, UtangDagang, Kerugian, Transaksi, Retur, Shift, Laporan, ...
app/Http/Controllers/Kasir/   ShiftKasir, TransaksiKasir, ReturKasir
app/Http/Controllers/Api/     SinkronTransaksi
app/Http/Middleware/          PastikanPeran, AutentikasiDasarApi
app/Services/                 SimpanTransaksi, KelolaShift, PengajuanRetur, PersetujuanRetur, VerifikasiPenerimaan,
                              DeteksiDuplikat, RingkasanShift, LaporanPenjualan
resources/views/              Template Blade (layout responsif, siap cetak)
database/migrations/          Skema tabel
database/seeders/             Data uji studi kasus
tests/Feature/                Uji otomatis Pest (UatSinarMartTest = pemetaan Lembar UAT)
```
