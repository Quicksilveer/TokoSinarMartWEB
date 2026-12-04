<?php

namespace App\Models;

use App\Enums\StatusVerifikasi;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Uang yang diambil dari laci kasir selama shift. Hanya mengurangi uang seharusnya
 * setelah disetujui pemilik (Bukti 5: catatan "ambil Rp5.000").
 */
#[Table('pengeluaran_kas')]
#[Fillable(['shift_id', 'nominal', 'keperluan', 'status', 'diputuskan_oleh', 'alasan_keputusan'])]
class PengeluaranKas extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nominal' => 'integer',
            'status' => StatusVerifikasi::class,
        ];
    }

    /**
     * @return BelongsTo<Shift, $this>
     */
    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function pemutus(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diputuskan_oleh');
    }
}
