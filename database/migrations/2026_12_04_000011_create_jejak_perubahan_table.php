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
        if (Schema::hasTable('jejak_perubahan')) {
            return;
        }

        Schema::create('jejak_perubahan', function (Blueprint $table) {
            $table->integer('id', true);
            $table->dateTime('waktu')->useCurrent();
            $table->integer('pengguna_id')->nullable();
            $table->foreign('pengguna_id')->references('id')->on('pengguna');
            $table->string('tabel', 50);
            $table->string('aksi', 50);
            $table->text('nilai_lama')->nullable();
            $table->text('nilai_baru')->nullable();
            $table->text('alasan')->nullable();

            $table->index(['tabel', 'waktu']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jejak_perubahan');
    }
};
