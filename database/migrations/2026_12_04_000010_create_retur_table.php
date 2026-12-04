<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Tabel ini sudah ada bila database dipakai bersama aplikasi kasir desktop;
     * dalam hal itu tabel tidak dibuat ulang (kolom tambahan diatur migrasi penyesuaian).
     */
    public function up(): void
    {
        if (Schema::hasTable('retur')) {
            return;
        }

        Schema::create('retur', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('no_retur', 30)->unique();
            $table->integer('transaksi_id');
            $table->foreign('transaksi_id')->references('id')->on('transaksi');
            $table->string('kode_barang', 20);
            $table->foreign('kode_barang')->references('kode')->on('barang');
            $table->integer('jumlah');
            $table->string('alasan');
            $table->string('tindakan', 20);
            $table->boolean('layak_jual')->default(false);
            $table->decimal('nilai_pengembalian', 12, 2)->default(0);
            $table->string('status', 20)->default('menunggu')->index();
            $table->integer('disetujui_oleh')->nullable();
            $table->foreign('disetujui_oleh')->references('id')->on('pengguna');
            $table->dateTime('disetujui_pada')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('retur');
    }
};
