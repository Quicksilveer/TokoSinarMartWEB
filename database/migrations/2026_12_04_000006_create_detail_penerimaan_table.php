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
        if (Schema::hasTable('detail_penerimaan')) {
            return;
        }

        Schema::create('detail_penerimaan', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('penerimaan_id');
            $table->foreign('penerimaan_id')->references('id')->on('penerimaan')->cascadeOnDelete();
            $table->string('kode_barang', 20);
            $table->foreign('kode_barang')->references('kode')->on('barang');
            $table->integer('jumlah_faktur');
            $table->integer('jumlah_baik');
            $table->integer('jumlah_rusak')->default(0);
            $table->decimal('harga_beli', 12, 2)->nullable();
            $table->string('catatan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('detail_penerimaan');
    }
};
