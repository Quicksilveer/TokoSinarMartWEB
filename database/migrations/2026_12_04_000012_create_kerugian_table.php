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
        Schema::create('kerugian', function (Blueprint $table) {
            $table->integer('id', true);
            $table->date('tanggal')->index();
            $table->string('kode_barang', 20);
            $table->foreign('kode_barang')->references('kode')->on('barang');
            $table->unsignedInteger('jumlah');
            $table->decimal('nilai', 12, 2);
            $table->string('sumber', 20);
            $table->integer('referensi_id');
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kerugian');
    }
};
