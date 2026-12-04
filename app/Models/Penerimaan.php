<?php

namespace App\Models;

use App\Enums\StatusBayar;
use App\Enums\StatusVerifikasi;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Penerimaan barang dari pemasok. Stok baru bertambah setelah diverifikasi pemilik.
 */
#[Table('penerimaan')]
#[Fillable(['no_faktur', 'pesanan_pembelian_id', 'dibayar_pada', 'pemasok_id', 'tanggal', 'status_verifikasi', 'status_bayar', 'jatuh_tempo', 'dibuat_oleh', 'diverifikasi_oleh', 'diverifikasi_pada', 'catatan_verifikasi'])]
class Penerimaan extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jatuh_tempo' => 'date',
            'diverifikasi_pada' => 'datetime',
            'dibayar_pada' => 'datetime',
            'status_verifikasi' => StatusVerifikasi::class,
            'status_bayar' => StatusBayar::class,
        ];
    }

    public function isMenunggu(): bool
    {
        return $this->status_verifikasi === StatusVerifikasi::Menunggu;
    }

    /**
     * @return BelongsTo<Pemasok, $this>
     */
    public function pemasok(): BelongsTo
    {
        return $this->belongsTo(Pemasok::class);
    }

    /**
     * @return BelongsTo<PesananPembelian, $this>
     */
    public function pesananPembelian(): BelongsTo
    {
        return $this->belongsTo(PesananPembelian::class);
    }

    /**
     * @return HasMany<DetailPenerimaan, $this>
     */
    public function detail(): HasMany
    {
        return $this->hasMany(DetailPenerimaan::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }
}
