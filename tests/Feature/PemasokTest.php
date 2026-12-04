<?php

use App\Enums\StatusBayar;
use App\Enums\StatusVerifikasi;
use App\Models\Barang;
use App\Models\Pemasok;
use App\Models\Penerimaan;
use App\Models\PesananPembelian;
use App\Models\User;

function buatDataPemasok(Pemasok $pemasok, string $noFaktur, string $noPo): array
{
    $admin = User::factory()->adminGudang()->create();
    $barang = Barang::factory()->create();

    $pesanan = PesananPembelian::create(['no_po' => $noPo, 'pemasok_id' => $pemasok->id, 'tanggal' => '2026-12-04', 'status' => 'menunggu_penerimaan', 'dibuat_oleh' => $admin->id]);
    $pesanan->detail()->create(['kode_barang' => $barang->kode, 'jumlah' => 24]);

    $penerimaan = Penerimaan::create([
        'no_faktur' => $noFaktur, 'pemasok_id' => $pemasok->id, 'pesanan_pembelian_id' => $pesanan->id, 'tanggal' => '2026-12-05',
        'status_verifikasi' => StatusVerifikasi::Menunggu, 'status_bayar' => StatusBayar::Utang, 'jatuh_tempo' => '2027-01-04', 'dibuat_oleh' => $admin->id,
    ]);
    $penerimaan->detail()->create(['kode_barang' => $barang->kode, 'jumlah_faktur' => 24, 'jumlah_baik' => 22, 'jumlah_rusak' => 2, 'catatan' => '2 botol penyok']);

    return [$pesanan, $penerimaan];
}

test('UAT 29: pemasok login dan hanya melihat menu pesanan, penerimaan, dan utang miliknya', function () {
    $pemasok = User::factory()->pemasok()->create(['username' => 'pemasok1']);

    $this->post(route('login.store'), ['username' => 'pemasok1', 'password' => 'password'])
        ->assertRedirect(route('dashboard'));

    $this->get(route('dashboard'))->assertRedirect(route('pemasok.beranda'));
    $this->get(route('pemasok.beranda'))->assertOk()
        ->assertSee('Pesanan restok untuk Anda')
        ->assertSee('Status penerimaan barang')
        ->assertSee('Utang toko kepada Anda')
        ->assertDontSee('Data Barang')
        ->assertDontSee('Laporan');
});

test('UAT 30: pemasok melihat pesanan restok, penerimaan 22 baik / 2 rusak, dan status utang dengan jatuh tempo', function () {
    $akun = User::factory()->pemasok()->create();
    [$pesanan, $penerimaan] = buatDataPemasok($akun->pemasok, 'FKT-AIR-24', 'PO-20261204-0001');

    $this->actingAs($akun)->get(route('pemasok.beranda'))->assertOk()
        ->assertSee('PO-20261204-0001')
        ->assertSee('FKT-AIR-24')
        ->assertSee('04/01/2027');

    $this->actingAs($akun)->get(route('pemasok.penerimaan', $penerimaan))->assertOk()
        ->assertSeeInOrder(['24', '22', '2', '2 botol penyok']);

    $this->actingAs($akun)->get(route('pemasok.pesanan', $pesanan))->assertOk()->assertSee('24');

    $penerimaan->update(['dibayar_pada' => now()]);
    $this->actingAs($akun)->get(route('pemasok.beranda'))->assertSee('Lunas');
});

test('UAT 31: pemasok tidak dapat membuka data pemasok lain maupun halaman admin', function () {
    $akunA = User::factory()->pemasok()->create();
    $akunB = User::factory()->pemasok()->create();
    [$pesananB, $penerimaanB] = buatDataPemasok($akunB->pemasok, 'FKT-B-01', 'PO-B-0001');

    $this->actingAs($akunA)->get(route('pemasok.beranda'))->assertOk()->assertDontSee('FKT-B-01');
    $this->actingAs($akunA)->get(route('pemasok.penerimaan', $penerimaanB))->assertForbidden();
    $this->actingAs($akunA)->get(route('pemasok.pesanan', $pesananB))->assertForbidden();

    foreach (['barang.index', 'laporan.index', 'penerimaan.index', 'utang.index', 'transaksi.index', 'kasir.transaksi.create'] as $rute) {
        $this->actingAs($akunA)->get(route($rute))->assertForbidden()->assertSee('Akses Ditolak');
    }
});

test('peran lain tidak dapat membuka halaman pemasok', function () {
    foreach ([User::factory()->pemilik()->create(), User::factory()->adminGudang()->create(), User::factory()->kasir()->create()] as $pengguna) {
        $this->actingAs($pengguna)->get(route('pemasok.beranda'))->assertForbidden();
    }
});
