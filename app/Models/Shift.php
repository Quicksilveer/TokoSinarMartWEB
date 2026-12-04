<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Shift kasir. Setelah ditutup, rekap terkunci dan tidak dapat diubah.
 */
#[Table('shift')]
#[Fillable(['kasir_id', 'jenis_shift', 'waktu_buka', 'waktu_tutup', 'modal_awal', 'uang_fisik', 'selisih', 'terkunci', 'catatan_klarifikasi'])]
class Shift extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'waktu_buka' => 'datetime',
            'waktu_tutup' => 'datetime',
            'jenis_shift' => 'integer',
            'modal_awal' => 'integer',
            'uang_fisik' => 'integer',
            'selisih' => 'integer',
            'terkunci' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function kasir(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kasir_id');
    }

    /**
     * Shift 1 (07.00-14.00) atau Shift 2 (14.00-21.00); shift buatan aplikasi desktop
     * tidak menyimpan jenis_shift sehingga ditentukan dari jam buka.
     */
    public function nomorShift(): int
    {
        return $this->jenis_shift ?? ($this->waktu_buka->hour < 14 ? 1 : 2);
    }

    public function isTerbuka(): bool
    {
        return $this->waktu_tutup === null;
    }

    /**
     * @return HasMany<PengeluaranKas, $this>
     */
    public function pengeluaranKas(): HasMany
    {
        return $this->hasMany(PengeluaranKas::class);
    }

    /**
     * @return HasMany<Transaksi, $this>
     */
    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class);
    }
}
