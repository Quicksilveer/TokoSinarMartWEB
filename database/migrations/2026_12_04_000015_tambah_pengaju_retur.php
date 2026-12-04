<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kasir yang mengajukan retur. Uang kembali retur dicatat sebagai kas keluar di shift kasir tersebut.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('retur', 'diajukan_oleh')) {
            return;
        }

        Schema::table('retur', function (Blueprint $table): void {
            $table->integer('diajukan_oleh')->nullable();
            $table->foreign('diajukan_oleh')->references('id')->on('pengguna');
        });
    }

    /**
     * Kolom tidak dihapus saat rollback agar data bersama tetap aman.
     */
    public function down(): void
    {
        //
    }
};
