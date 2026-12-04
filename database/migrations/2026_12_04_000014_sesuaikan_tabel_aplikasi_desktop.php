<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menambahkan kolom yang dibutuhkan aplikasi web ke tabel milik aplikasi kasir desktop
 * (database bersama). Hanya menambah kolom yang belum ada; tidak mengubah atau menghapus
 * kolom, data, trigger, maupun prosedur yang sudah ada. Pada instalasi baru semua kolom
 * sudah dibuat oleh migrasi sebelumnya sehingga migrasi ini tidak melakukan apa-apa.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->tambahKolom('pengguna', [
            'remember_token' => fn (Blueprint $table) => $table->rememberToken(),
        ]);
        $this->tambahTimestamps(['pengguna', 'barang', 'pemasok', 'penerimaan', 'detail_penerimaan', 'shift', 'transaksi', 'detail_transaksi']);

        $this->tambahKolom('barang', [
            'harga_di_bawah_beli_disetujui' => fn (Blueprint $table) => $table->boolean('harga_di_bawah_beli_disetujui')->default(false),
        ]);

        $this->tambahKolom('penerimaan', [
            'pesanan_pembelian_id' => function (Blueprint $table): void {
                $table->integer('pesanan_pembelian_id')->nullable();
                $table->foreign('pesanan_pembelian_id')->references('id')->on('pesanan_pembelian');
            },
            'dibayar_pada' => fn (Blueprint $table) => $table->dateTime('dibayar_pada')->nullable(),
            'diverifikasi_pada' => fn (Blueprint $table) => $table->dateTime('diverifikasi_pada')->nullable(),
            'catatan_verifikasi' => fn (Blueprint $table) => $table->text('catatan_verifikasi')->nullable(),
        ]);

        if (! Schema::hasColumn('detail_penerimaan', 'harga_beli')) {
            Schema::table('detail_penerimaan', fn (Blueprint $table) => $table->decimal('harga_beli', 12, 2)->nullable());

            DB::table('detail_penerimaan')->whereNull('harga_beli')->update([
                'harga_beli' => DB::raw('(SELECT harga_beli FROM barang WHERE barang.kode = detail_penerimaan.kode_barang)'),
            ]);
        }

        if (! Schema::hasColumn('shift', 'jenis_shift')) {
            Schema::table('shift', fn (Blueprint $table) => $table->unsignedTinyInteger('jenis_shift')->nullable());
        }

        $this->tambahKolom('transaksi', [
            'referensi_bayar' => fn (Blueprint $table) => $table->string('referensi_bayar', 100)->nullable(),
        ]);

        $returTanpaWaktu = ! Schema::hasColumn('retur', 'created_at');

        $this->tambahKolom('retur', [
            'nilai_pengembalian' => fn (Blueprint $table) => $table->decimal('nilai_pengembalian', 12, 2)->default(0),
            'disetujui_pada' => fn (Blueprint $table) => $table->dateTime('disetujui_pada')->nullable(),
            'created_at' => fn (Blueprint $table) => $table->timestamp('created_at')->nullable()->useCurrent(),
            'updated_at' => fn (Blueprint $table) => $table->timestamp('updated_at')->nullable(),
        ]);

        if ($returTanpaWaktu) {
            DB::table('retur')->update(['created_at' => null]);
        }

        $this->isiNilaiPengembalianRetur();
    }

    /**
     * Retur lama buatan desktop belum punya nilai pengembalian: harga satuan × jumlah,
     * dipotong diskon transaksi secara proporsional.
     */
    private function isiNilaiPengembalianRetur(): void
    {
        DB::table('retur')
            ->join('transaksi', 'transaksi.id', '=', 'retur.transaksi_id')
            ->join('detail_transaksi', function ($join): void {
                $join->on('detail_transaksi.transaksi_id', '=', 'retur.transaksi_id')
                    ->on('detail_transaksi.kode_barang', '=', 'retur.kode_barang');
            })
            ->where('retur.tindakan', 'uang_kembali')
            ->where('retur.nilai_pengembalian', 0)
            ->select('retur.id', 'retur.jumlah', 'detail_transaksi.harga_satuan', 'transaksi.subtotal', 'transaksi.total')
            ->get()
            ->each(fn (object $retur) => DB::table('retur')->where('id', $retur->id)->update([
                'nilai_pengembalian' => round($retur->harga_satuan * $retur->jumlah * $retur->total / max(1, $retur->subtotal)),
            ]));
    }

    /**
     * Kolom tambahan sengaja tidak dihapus saat rollback agar data bersama tetap aman.
     */
    public function down(): void
    {
        //
    }

    /**
     * @param  array<string, callable(Blueprint): mixed>  $daftarKolom
     */
    private function tambahKolom(string $tabel, array $daftarKolom): void
    {
        foreach ($daftarKolom as $kolom => $definisi) {
            if (! Schema::hasColumn($tabel, $kolom)) {
                Schema::table($tabel, fn (Blueprint $table) => $definisi($table));
            }
        }
    }

    /**
     * @param  list<string>  $daftarTabel
     */
    private function tambahTimestamps(array $daftarTabel): void
    {
        foreach ($daftarTabel as $tabel) {
            if (! Schema::hasColumn($tabel, 'created_at')) {
                Schema::table($tabel, fn (Blueprint $table) => $table->nullableTimestamps());
            }
        }
    }
};
