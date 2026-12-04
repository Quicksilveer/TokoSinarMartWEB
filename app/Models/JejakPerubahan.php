<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Jejak audit setiap perubahan data penting. Hanya boleh ditambah, tidak diubah.
 */
#[Table('jejak_perubahan', timestamps: false)]
#[Fillable(['waktu', 'pengguna_id', 'tabel', 'aksi', 'nilai_lama', 'nilai_baru', 'alasan'])]
class JejakPerubahan extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'waktu' => 'datetime',
            'nilai_lama' => 'json',
            'nilai_baru' => 'json',
        ];
    }

    /**
     * @param  array<string, mixed>|null  $nilaiLama
     * @param  array<string, mixed>|null  $nilaiBaru
     */
    public static function catat(string $tabel, string $aksi, ?array $nilaiLama, ?array $nilaiBaru, ?string $alasan = null): self
    {
        return self::create([
            'waktu' => now(),
            'pengguna_id' => auth()->id(),
            'tabel' => $tabel,
            'aksi' => $aksi,
            'nilai_lama' => $nilaiLama,
            'nilai_baru' => $nilaiBaru,
            'alasan' => $alasan,
        ]);
    }

    /**
     * Nilai untuk ditampilkan: JSON dari aplikasi web, atau teks "kunci=nilai;..." dari
     * trigger dan prosedur aplikasi desktop.
     */
    public function tampilkanNilai(string $kolom): string
    {
        $mentah = $this->getRawOriginal($kolom);

        if ($mentah === null || $mentah === '') {
            return '-';
        }

        return json_validate($mentah) ? json_encode(json_decode($mentah, true), JSON_UNESCAPED_UNICODE) : $mentah;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
