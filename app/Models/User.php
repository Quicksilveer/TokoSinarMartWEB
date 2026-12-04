<?php

namespace App\Models;

use App\Enums\Peran;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Pengguna aplikasi (tabel `pengguna`): pemilik, kasir, admin gudang, atau pemasok.
 * Akun pemasok terhubung ke satu baris `pemasok` lewat `pemasok_id`.
 */
#[Table('pengguna')]
#[Fillable(['nama', 'username', 'password_hash', 'peran', 'aktif', 'pemasok_id'])]
#[Hidden(['password_hash', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Kolom yang menyimpan password ter-hash.
     *
     * @var string
     */
    protected $authPasswordName = 'password_hash';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password_hash' => 'hashed',
            'peran' => Peran::class,
            'aktif' => 'boolean',
        ];
    }

    public function hasPeran(Peran ...$daftarPeran): bool
    {
        return in_array($this->peran, $daftarPeran, true);
    }

    public function isPemilik(): bool
    {
        return $this->peran === Peran::Pemilik;
    }

    /**
     * @return HasMany<Shift, $this>
     */
    public function shift(): HasMany
    {
        return $this->hasMany(Shift::class, 'kasir_id');
    }

    /**
     * Pemasok yang diwakili akun ini (hanya untuk peran pemasok).
     *
     * @return BelongsTo<Pemasok, $this>
     */
    public function pemasok(): BelongsTo
    {
        return $this->belongsTo(Pemasok::class, 'pemasok_id');
    }
}
