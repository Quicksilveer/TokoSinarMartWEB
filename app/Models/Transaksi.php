<?php

namespace App\Models;

use App\Enums\MetodeBayar;
use App\Enums\StatusTransaksi;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * Transaksi penjualan. Transaksi lunas tidak boleh diubah atau dihapus (aturan 6);
 * satu-satunya perubahan yang diizinkan adalah penandaan status duplikat oleh pemilik.
 */
#[Table('transaksi')]
#[Fillable(['no_transaksi', 'kunci_idempoten', 'shift_id', 'waktu', 'subtotal', 'diskon', 'total', 'metode_bayar', 'nominal_bayar', 'referensi_bayar', 'kembalian', 'status'])]
class Transaksi extends Model
{
    protected static function booted(): void
    {
        static::updating(function (Transaksi $transaksi): void {
            if (array_diff(array_keys($transaksi->getDirty()), ['status', 'updated_at']) !== []) {
                throw new LogicException('Transaksi lunas tidak boleh diubah; koreksi hanya melalui retur.');
            }
        });

        static::deleting(function (): void {
            throw new LogicException('Transaksi lunas tidak boleh dihapus; koreksi hanya melalui retur.');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'waktu' => 'datetime',
            'subtotal' => 'integer',
            'diskon' => 'integer',
            'total' => 'integer',
            'nominal_bayar' => 'integer',
            'kembalian' => 'integer',
            'metode_bayar' => MetodeBayar::class,
            'status' => StatusTransaksi::class,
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
     * @return HasMany<DetailTransaksi, $this>
     */
    public function detail(): HasMany
    {
        return $this->hasMany(DetailTransaksi::class);
    }

    /**
     * @return HasMany<Retur, $this>
     */
    public function retur(): HasMany
    {
        return $this->hasMany(Retur::class);
    }

    /**
     * Sidik jari isi transaksi (barang, total, dan metode bayar) untuk mendeteksi kiriman ganda.
     */
    public function sidikJari(): string
    {
        return $this->detail
            ->sortBy('kode_barang')
            ->map(fn (DetailTransaksi $detail): string => "{$detail->kode_barang}x{$detail->jumlah}@{$detail->harga_satuan}")
            ->implode('|').'#'.$this->total.'#'.$this->metode_bayar?->value;
    }
}
