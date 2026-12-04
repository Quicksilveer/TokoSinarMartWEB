<?php

use App\Enums\Peran;
use App\Enums\StatusVerifikasi;
use App\Models\Barang;
use App\Models\Kerugian;
use App\Models\PengeluaranKas;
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

test('retur uang kembali tidak bisa disetujui tanpa shift buka agar pengembalian tidak hilang dari kas', function () {
    $this->seed();
    $this->travelTo('2026-12-06 10:00:00');
    $jumlahPengeluaranAwal = PengeluaranKas::count();

    $this->actingAs(User::firstWhere('username', 'kasir1'))->post(route('kasir.retur.store'), [
        'no_transaksi' => 'TRX-20261205-0007', 'tindakan' => 'uang_kembali',
        'barang' => [['kode_barang' => 'B002', 'jumlah' => 1, 'alasan' => 'rusak', 'layak_jual' => 0]],
    ])->assertSessionHasNoErrors();

    $retur = Retur::latest('id')->first();

    $this->actingAs(User::firstWhere('username', 'owner'))
        ->post(route('retur.setujui', $retur), ['layak_jual' => 0])
        ->assertSessionHasErrors();

    expect($retur->fresh()->status)->toBe(StatusVerifikasi::Menunggu)
        ->and(PengeluaranKas::count())->toBe($jumlahPengeluaranAwal);
});

test('uang kembali retur dicatat di shift kasir lain yang sedang buka jika shift pengaju sudah tutup', function () {
    $this->seed();
    $this->travelTo('2026-12-06 10:00:00');

    $this->actingAs(User::firstWhere('username', 'kasir1'))->post(route('kasir.retur.store'), [
        'no_transaksi' => 'TRX-20261205-0007', 'tindakan' => 'uang_kembali',
        'barang' => [['kode_barang' => 'B002', 'jumlah' => 1, 'alasan' => 'rusak', 'layak_jual' => 0]],
    ])->assertSessionHasNoErrors();

    $kasirLain = User::create(['nama' => 'Dewi', 'username' => 'kasir2', 'password_hash' => 'password', 'peran' => Peran::Kasir, 'aktif' => true]);
    $this->actingAs($kasirLain)->post(route('kasir.shift.buka'), ['jenis_shift' => 1, 'modal_awal' => 100_000]);

    $retur = Retur::latest('id')->first();

    $this->actingAs(User::firstWhere('username', 'owner'))
        ->post(route('retur.setujui', $retur), ['layak_jual' => 0])
        ->assertSessionHasNoErrors();

    $pengembalian = PengeluaranKas::firstWhere('keperluan', "Uang kembali retur {$retur->no_retur}");

    expect($pengembalian->shift->kasir_id)->toBe($kasirLain->id)
        ->and($pengembalian->nominal)->toBe($retur->fresh()->nilai_pengembalian);
});
