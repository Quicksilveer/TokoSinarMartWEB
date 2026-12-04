<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('detail_penerimaan')]
#[Fillable(['penerimaan_id', 'kode_barang', 'jumlah_faktur', 'jumlah_baik', 'jumlah_rusak', 'harga_beli', 'catatan'])]
class DetailPenerimaan extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah_faktur' => 'integer',
            'jumlah_baik' => 'integer',
            'jumlah_rusak' => 'integer',
            'harga_beli' => 'integer',
        ];
    }

    /**
     * Harga beli saat penerimaan; rincian buatan aplikasi desktop memakai harga beli barang.
     */
    public function hargaBeli(): int
    {
        return $this->harga_beli ?? $this->barang->harga_beli;
    }

    /**
     * @return BelongsTo<Penerimaan, $this>
     */
    public function penerimaan(): BelongsTo
    {
        return $this->belongsTo(Penerimaan::class);
    }

    /**
     * @return BelongsTo<Barang, $this>
     */
    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'kode_barang', 'kode');
    }
}
