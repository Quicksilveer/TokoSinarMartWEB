<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pesanan_pembelian', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('no_po', 30)->unique();
            $table->integer('pemasok_id');
            $table->foreign('pemasok_id')->references('id')->on('pemasok');
            $table->date('tanggal');
            $table->string('status', 30)->default('menunggu_penerimaan')->index();
            $table->string('catatan')->nullable();
            $table->integer('dibuat_oleh');
            $table->foreign('dibuat_oleh')->references('id')->on('pengguna');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pesanan_pembelian');
    }
};
