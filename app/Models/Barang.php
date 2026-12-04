<?php

namespace App\Models;

use Database\Factories\BarangFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Data barang dengan kode unik (barcode) sebagai kunci utama.
 */
#[Table('barang', key: 'kode', keyType: 'string', incrementing: false)]
#[Fillable(['kode', 'nama', 'kategori', 'satuan', 'harga_beli', 'harga_jual', 'harga_di_bawah_beli_disetujui', 'stok', 'stok_minimum', 'aktif'])]
class Barang extends Model
{
    /** @use HasFactory<BarangFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'harga_beli' => 'integer',
            'harga_jual' => 'integer',
            'harga_di_bawah_beli_disetujui' => 'boolean',
            'stok' => 'integer',
            'stok_minimum' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    /**
     * Barang aktif yang stoknya mencapai atau di bawah batas minimum (aturan 8).
     *
     * @param  Builder<Barang>  $query
     */
    #[Scope]
    protected function stokMenipis(Builder $query): void
    {
        $query->where('aktif', true)->whereColumn('stok', '<=', 'stok_minimum');
    }

    public function isStokMenipis(): bool
    {
        return $this->stok <= $this->stok_minimum;
    }

    /**
     * @return HasMany<DetailPenerimaan, $this>
     */
    public function detailPenerimaan(): HasMany
    {
        return $this->hasMany(DetailPenerimaan::class, 'kode_barang', 'kode');
    }
}
