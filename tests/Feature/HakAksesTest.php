<?php

use App\Models\User;

test('tamu diarahkan ke halaman login', function (string $rute) {
    $this->get(route($rute))->assertRedirect(route('login'));
})->with(['dashboard', 'barang.index', 'laporan.index']);

test('admin gudang dapat membuka menu barang, stok, dan penerimaan', function (string $rute) {
    $this->actingAs(User::factory()->adminGudang()->create())
        ->get(route($rute))
        ->assertOk();
})->with(['dashboard', 'barang.index', 'barang.create', 'stok.index', 'penerimaan.index', 'penerimaan.create']);

test('admin gudang tidak dapat membuka menu khusus pemilik', function (string $rute) {
    $this->actingAs(User::factory()->adminGudang()->create())
        ->get(route($rute))
        ->assertForbidden();
})->with(['transaksi.index', 'retur.index', 'shift.index', 'laporan.index', 'jejak.index']);

test('kasir hanya dapat membuka dashboard kasir', function () {
    $kasir = User::factory()->kasir()->create();

    $this->actingAs($kasir)->get(route('dashboard'))->assertOk()->assertSee('Riwayat shift saya');
    $this->actingAs($kasir)->get(route('barang.index'))->assertForbidden();
    $this->actingAs($kasir)->get(route('penerimaan.index'))->assertForbidden();
    $this->actingAs($kasir)->get(route('laporan.index'))->assertForbidden();
});

test('pemilik dapat membuka semua menu', function (string $rute) {
    $this->seed();

    $this->actingAs(User::firstWhere('username', 'owner'))
        ->get(route($rute))
        ->assertOk();
})->with(['dashboard', 'barang.index', 'stok.index', 'penerimaan.index', 'transaksi.index', 'retur.index', 'shift.index', 'laporan.index', 'jejak.index']);

test('halaman detail dan form dapat dibuka pemilik dengan data studi kasus', function () {
    $this->seed();
    $pemilik = User::firstWhere('username', 'owner');

    $this->actingAs($pemilik)->get(route('penerimaan.show', 1))->assertOk()->assertSee('Terima barang');
    $this->actingAs($pemilik)->get(route('transaksi.show', 2))->assertOk()->assertSee('Diduga dobel');
    $this->actingAs($pemilik)->get(route('retur.show', 1))->assertOk()->assertSee('Masih dalam batas');
    $this->actingAs($pemilik)->get(route('barang.edit', 'B001'))->assertOk()->assertSee('Harga jual');
    $this->actingAs($pemilik)->get(route('laporan.index', ['periode' => 'bulanan', 'tanggal' => '2026-12-05']))->assertOk()->assertSee('Beras 5 kg');
});
