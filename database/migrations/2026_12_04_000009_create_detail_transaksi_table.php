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
        if (Schema::hasTable('detail_transaksi')) {
            return;
        }

        Schema::create('detail_transaksi', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('transaksi_id');
            $table->foreign('transaksi_id')->references('id')->on('transaksi');
            $table->string('kode_barang', 20);
            $table->foreign('kode_barang')->references('kode')->on('barang');
            $table->integer('jumlah');
            $table->decimal('harga_satuan', 12, 2);
            $table->decimal('harga_beli', 12, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('detail_transaksi');
    }
};
