<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Peran pemasok (hanya di website): akun pemasok melihat pesanan restok, penerimaan,
 * dan status utang miliknya sendiri. Hanya menambah; data desktop tidak berubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            $kolom = DB::selectOne("SHOW COLUMNS FROM pengguna WHERE Field = 'peran'");

            if ($kolom && str_starts_with($kolom->Type, 'enum(') && ! str_contains($kolom->Type, "'pemasok'")) {
                DB::statement("ALTER TABLE pengguna MODIFY peran ENUM('pemilik','kasir','admin_gudang','pemasok') NOT NULL");
            }
        }

        if (! Schema::hasColumn('pengguna', 'pemasok_id')) {
            Schema::table('pengguna', function (Blueprint $table): void {
                $table->integer('pemasok_id')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('pengguna', 'pemasok_id')) {
            Schema::table('pengguna', function (Blueprint $table): void {
                $table->dropIndex(['pemasok_id']);
                $table->dropColumn('pemasok_id');
            });
        }
    }
};
