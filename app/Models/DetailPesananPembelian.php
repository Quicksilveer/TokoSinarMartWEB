<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('detail_pesanan_pembelian')]
#[Fillable(['pesanan_pembelian_id', 'kode_barang', 'jumlah'])]
class DetailPesananPembelian extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['jumlah' => 'integer'];
    }

    /**
     * @return BelongsTo<Barang, $this>
     */
    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'kode_barang', 'kode');
    }
}
