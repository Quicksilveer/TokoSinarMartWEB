<?php

namespace App\Services;

use App\Enums\MetodeBayar;
use App\Enums\StatusTransaksi;
use App\Enums\StatusVerifikasi;
use App\Models\JejakPerubahan;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Buka dan tutup shift kasir (P3 & P6, aturan 9).
 */
class KelolaShift
{
    public function shiftTerbuka(User $kasir): ?Shift
    {
        return $kasir->shift()->whereNull('waktu_tutup')->latest('waktu_buka')->first();
    }

    public function buka(User $kasir, int $jenisShift, int $modalAwal): Shift
    {
        return DB::transaction(function () use ($kasir, $jenisShift, $modalAwal): Shift {
            User::query()->lockForUpdate()->find($kasir->id);

            if ($this->shiftTerbuka($kasir)) {
                throw ValidationException::withMessages(['jenis_shift' => 'Kamu masih punya shift yang belum ditutup. Tutup dulu shift itu, baru buka yang baru.']);
            }

            $shift = $kasir->shift()->create([
                'jenis_shift' => $jenisShift,
                'waktu_buka' => now(),
                'modal_awal' => $modalAwal,
                'terkunci' => false,
            ]);

            JejakPerubahan::catat('shift', 'buka', null, ['id' => $shift->id, 'jenis_shift' => $jenisShift, 'modal_awal' => $modalAwal]);

            return $shift;
        });
    }

    /**
     * Menutup shift: uang seharusnya = modal awal + penjualan tunai. Pengeluaran kas
     * dicatat menunggu persetujuan pemilik. Setelah ditutup, rekap terkunci.
     *
     * @param  list<array{nominal: int, keperluan: string}>  $daftarPengeluaran
     */
    public function tutup(Shift $shift, int $uangFisik, array $daftarPengeluaran = [], ?string $catatan = null): Shift
    {
        return DB::transaction(function () use ($shift, $uangFisik, $daftarPengeluaran, $catatan): Shift {
            $shift = Shift::query()->lockForUpdate()->findOrFail($shift->id);

            if (! $shift->isTerbuka()) {
                throw ValidationException::withMessages(['uang_fisik' => 'Shift ini sudah ditutup.']);
            }

            $penjualanTunai = (int) $shift->transaksi()
                ->where('status', StatusTransaksi::Lunas)
                ->where('metode_bayar', MetodeBayar::Tunai)
                ->sum('total');

            $kasKeluarDisetujui = (int) $shift->pengeluaranKas()->where('status', StatusVerifikasi::Disetujui)->sum('nominal');

            foreach ($daftarPengeluaran as $pengeluaran) {
                $shift->pengeluaranKas()->create($pengeluaran + ['status' => StatusVerifikasi::Menunggu]);
            }

            $shift->update([
                'waktu_tutup' => now(),
                'uang_fisik' => $uangFisik,
                'selisih' => $uangFisik - ($shift->modal_awal + $penjualanTunai - $kasKeluarDisetujui),
                'terkunci' => true,
                'catatan_klarifikasi' => $catatan,
            ]);

            JejakPerubahan::catat('shift', 'tutup', ['id' => $shift->id, 'terkunci' => false], [
                'id' => $shift->id,
                'uang_fisik' => $uangFisik,
                'selisih' => $shift->selisih,
                'terkunci' => true,
            ], $catatan);

            return $shift;
        });
    }
}
