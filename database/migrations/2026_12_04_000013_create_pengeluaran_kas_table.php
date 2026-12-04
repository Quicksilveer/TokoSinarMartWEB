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
        Schema::create('pengeluaran_kas', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('shift_id');
            $table->foreign('shift_id')->references('id')->on('shift');
            $table->decimal('nominal', 12, 2);
            $table->string('keperluan');
            $table->string('status', 20)->default('menunggu')->index();
            $table->integer('diputuskan_oleh')->nullable();
            $table->foreign('diputuskan_oleh')->references('id')->on('pengguna');
            $table->string('alasan_keputusan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengeluaran_kas');
    }
};
