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
        if (Schema::hasTable('penerimaan')) {
            return;
        }

        Schema::create('penerimaan', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('no_faktur', 50)->unique();
            $table->integer('pesanan_pembelian_id')->nullable();
            $table->foreign('pesanan_pembelian_id')->references('id')->on('pesanan_pembelian');
            $table->integer('pemasok_id');
            $table->foreign('pemasok_id')->references('id')->on('pemasok');
            $table->date('tanggal');
            $table->string('status_verifikasi', 20)->default('menunggu')->index();
            $table->string('status_bayar', 20)->default('tunai');
            $table->date('jatuh_tempo')->nullable();
            $table->dateTime('dibayar_pada')->nullable();
            $table->integer('dibuat_oleh');
            $table->foreign('dibuat_oleh')->references('id')->on('pengguna');
            $table->integer('diverifikasi_oleh')->nullable();
            $table->foreign('diverifikasi_oleh')->references('id')->on('pengguna');
            $table->dateTime('diverifikasi_pada')->nullable();
            $table->text('catatan_verifikasi')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('penerimaan');
    }
};
