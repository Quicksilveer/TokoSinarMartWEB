<?php

use App\Enums\StatusVerifikasi;
use App\Models\Barang;
use App\Models\Kerugian;
use App\Models\Retur;
use App\Models\User;

test('retur barang tidak layak jual disetujui tanpa menambah stok dan dicatat sebagai kerugian', function () {
    $this->seed();
    $retur = Retur::firstWhere('no_retur', 'RTR-20261206-0001');

    $this->actingAs(User::firstWhere('username', 'owner'))
        ->post(route('retur.setujui', $retur), ['layak_jual' => 0])
        ->assertSessionHasNoErrors();

    $kerugian = Kerugian::firstWhere('sumber', 'retur');

    expect($retur->fresh()->status)->toBe(StatusVerifikasi::Disetujui)
        ->and(Barang::find('B003')->stok)->toBe(120)
        ->and($kerugian->jumlah)->toBe(1)
        ->and($kerugian->nilai)->toBe(3_800);
});

test('retur barang layak jual mengembalikan stok', function () {
    $this->seed();
    $retur = Retur::firstWhere('no_retur', 'RTR-20261206-0001');

    $this->actingAs(User::firstWhere('username', 'owner'))
        ->post(route('retur.setujui', $retur), ['layak_jual' => 1]);

    expect(Barang::find('B003')->stok)->toBe(121)
        ->and(Kerugian::count())->toBe(0);
});

test('retur yang melewati batas dua hari tidak dapat disetujui', function () {
    $this->seed();
    $retur = Retur::firstWhere('no_retur', 'RTR-20261206-0001');
    $retur->forceFill(['created_at' => '2026-12-09 09:00:00'])->save();

    $this->actingAs(User::firstWhere('username', 'owner'))
        ->post(route('retur.setujui', $retur), ['layak_jual' => 0])
        ->assertSessionHasErrors('retur');

    expect($retur->fresh()->status)->toBe(StatusVerifikasi::Menunggu);
});

test('admin gudang tidak dapat menyetujui retur', function () {
    $this->seed();

    $this->actingAs(User::firstWhere('username', 'gudang1'))
        ->post(route('retur.setujui', Retur::first()), ['layak_jual' => 1])
        ->assertForbidden();
});
