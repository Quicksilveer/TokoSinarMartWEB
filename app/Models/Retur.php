<?php

namespace App\Models;

use App\Enums\StatusVerifikasi;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Nota retur pelanggan; maksimal 2 hari setelah pembelian (aturan 7).
 */
#[Table('retur')]
#[Fillable(['no_retur', 'transaksi_id', 'kode_barang', 'jumlah', 'alasan', 'tindakan', 'layak_jual', 'nilai_pengembalian', 'status', 'disetujui_oleh', 'disetujui_pada', 'diajukan_oleh', 'created_at'])]
class Retur extends Model
{
    public const int BATAS_HARI = 2;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'layak_jual' => 'boolean',
            'nilai_pengembalian' => 'integer',
            'status' => StatusVerifikasi::class,
            'disetujui_pada' => 'datetime',
        ];
    }

    public function isMenunggu(): bool
    {
        return $this->status === StatusVerifikasi::Menunggu;
    }

    /**
     * Retur lama buatan aplikasi desktop tidak menyimpan waktu pengajuan; batas waktunya
     * diperiksa terhadap waktu persetujuan.
     */
    public function masihDalamBatasWaktu(): bool
    {
        return ($this->created_at ?? now())->lessThanOrEqualTo($this->transaksi->waktu->copy()->addDays(self::BATAS_HARI)->endOfDay());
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

    /**
     * @return BelongsTo<User, $this>
     */
    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }
}
