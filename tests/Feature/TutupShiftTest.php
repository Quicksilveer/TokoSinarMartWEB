<?php

use App\Models\Shift;
use App\Models\User;
use App\Services\RingkasanShift;

test('ringkasan shift menghitung selisih dengan dan tanpa transaksi duplikat', function () {
    $this->seed();

    $ringkasan = app(RingkasanShift::class)->hitung(Shift::first());

    expect($ringkasan['jumlah_transaksi'])->toBe(2)
        ->and($ringkasan['penjualan_per_metode']['tunai'])->toBe(226_100)
        ->and($ringkasan['uang_seharusnya'])->toBe(426_100)
        ->and($ringkasan['selisih'])->toBe(-118_050)
        ->and($ringkasan['transaksi_diduga_duplikat'])->toBe(['TRX-20261205-0008'])
        ->and($ringkasan['uang_seharusnya_tanpa_duplikat'])->toBe(313_050)
        ->and($ringkasan['selisih_tanpa_duplikat'])->toBe(-5_000);
});

test('halaman tutup shift menampilkan status kunci dan catatan yang perlu diklarifikasi', function () {
    $this->seed();

    $this->actingAs(User::firstWhere('username', 'owner'))
        ->get(route('shift.show', Shift::first()))
        ->assertOk()
        ->assertSee('Terkunci')
        ->assertSee('ambil Rp5.000')
        ->assertSee('-Rp5.000')
        ->assertSee('Rp308.050');
});
