<?php

namespace App\Models;

use App\Enums\StatusPesanan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pesanan pembelian (PO) ke pemasok, dibuat dari daftar stok menipis (P2).
 */
#[Table('pesanan_pembelian')]
#[Fillable(['no_po', 'pemasok_id', 'tanggal', 'status', 'catatan', 'dibuat_oleh'])]
class PesananPembelian extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'status' => StatusPesanan::class,
        ];
    }

    /**
     * @return BelongsTo<Pemasok, $this>
     */
    public function pemasok(): BelongsTo
    {
        return $this->belongsTo(Pemasok::class);
    }

    /**
     * @return HasMany<DetailPesananPembelian, $this>
     */
    public function detail(): HasMany
    {
        return $this->hasMany(DetailPesananPembelian::class);
    }

    /**
     * @return HasMany<Penerimaan, $this>
     */
    public function penerimaan(): HasMany
    {
        return $this->hasMany(Penerimaan::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }
}
