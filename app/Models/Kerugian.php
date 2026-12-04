<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Barang rusak dari penerimaan atau retur yang dicatat sebagai kerugian (nilai = harga beli).
 */
#[Table('kerugian')]
#[Fillable(['tanggal', 'kode_barang', 'jumlah', 'nilai', 'sumber', 'referensi_id', 'keterangan'])]
class Kerugian extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jumlah' => 'integer',
            'nilai' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Barang, $this>
     */
    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'kode_barang', 'kode');
    }
}
