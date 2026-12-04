<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Rincian transaksi. Harga jual dan harga beli disalin saat transaksi agar
 * perubahan harga barang tidak mengubah transaksi lama.
 */
#[Table('detail_transaksi')]
#[Fillable(['transaksi_id', 'kode_barang', 'jumlah', 'harga_satuan', 'harga_beli'])]
class DetailTransaksi extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'harga_satuan' => 'integer',
            'harga_beli' => 'integer',
        ];
    }

    public function subtotal(): int
    {
        return $this->jumlah * $this->harga_satuan;
    }

    /**
     * @return BelongsTo<Transaksi, $this>
     */
    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class);
    }

    /**
     * @return BelongsTo<Barang, $this>
     */
    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'kode_barang', 'kode');
    }
}
