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
        if (Schema::hasTable('transaksi')) {
            return;
        }

        Schema::create('transaksi', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('no_transaksi', 30)->unique();
            $table->string('kunci_idempoten', 100)->nullable()->unique();
            $table->integer('shift_id');
            $table->foreign('shift_id')->references('id')->on('shift');
            $table->dateTime('waktu')->index();
            $table->decimal('subtotal', 12, 2);
            $table->decimal('diskon', 12, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->string('metode_bayar', 20);
            $table->decimal('nominal_bayar', 12, 2);
            $table->string('referensi_bayar', 100)->nullable();
            $table->decimal('kembalian', 12, 2)->default(0);
            $table->string('status', 20)->default('lunas')->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transaksi');
    }
};
