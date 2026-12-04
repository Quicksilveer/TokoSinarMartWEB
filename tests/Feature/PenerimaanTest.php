<?php

use App\Enums\StatusVerifikasi;
use App\Models\Barang;
use App\Models\JejakPerubahan;
use App\Models\Kerugian;
use App\Models\Pemasok;
use App\Models\Penerimaan;
use App\Models\User;

test('admin gudang mencatat penerimaan berstatus menunggu tanpa menambah stok', function () {
    $barang = Barang::factory()->create(['stok' => 10]);
    $pemasok = Pemasok::create(['nama' => 'CV Tirta']);

    $this->actingAs(User::factory()->adminGudang()->create())
        ->post(route('penerimaan.store'), [
            'no_faktur' => 'F-001', 'pemasok_id' => $pemasok->id, 'tanggal' => today()->toDateString(),
            'status_bayar' => 'utang', 'jatuh_tempo' => today()->addWeeks(2)->toDateString(),
            'item' => [['kode_barang' => $barang->kode, 'jumlah_faktur' => 24, 'jumlah_baik' => 22, 'jumlah_rusak' => 2, 'catatan' => '2 penyok']],
        ])
        ->assertSessionHasNoErrors();

    $penerimaan = Penerimaan::firstWhere('no_faktur', 'F-001');

    expect($penerimaan->status_verifikasi)->toBe(StatusVerifikasi::Menunggu)
        ->and($barang->fresh()->stok)->toBe(10);
});

test('jumlah bagus ditambah rusak tidak boleh melebihi faktur dan barang rusak wajib diberi catatan', function () {
    $barang = Barang::factory()->create();
    $pemasok = Pemasok::create(['nama' => 'CV Tirta']);

    $this->actingAs(User::factory()->adminGudang()->create())
        ->post(route('penerimaan.store'), [
            'no_faktur' => 'F-002', 'pemasok_id' => $pemasok->id, 'tanggal' => today()->toDateString(), 'status_bayar' => 'tunai',
            'item' => [['kode_barang' => $barang->kode, 'jumlah_faktur' => 24, 'jumlah_baik' => 20, 'jumlah_rusak' => 6]],
        ])
        ->assertSessionHasErrors(['item.0.jumlah_baik', 'item.0.catatan']);
});

test('admin gudang tidak dapat memverifikasi penerimaan', function () {
    $this->seed();
    $penerimaan = Penerimaan::first();

    $this->actingAs(User::firstWhere('username', 'gudang1'))
        ->post(route('penerimaan.setujui', $penerimaan))
        ->assertForbidden();

    expect(Barang::find('B004')->stok)->toBe(10);
});

test('pemilik menyetujui penerimaan: stok bertambah sebesar jumlah baik dan rusak dicatat kerugian', function () {
    $this->seed();
    $penerimaan = Penerimaan::first();

    $this->actingAs(User::firstWhere('username', 'owner'))
        ->post(route('penerimaan.setujui', $penerimaan), ['catatan' => 'Klaim 2 botol ke pemasok'])
        ->assertRedirect(route('penerimaan.show', $penerimaan));

    $kerugian = Kerugian::firstWhere('sumber', 'penerimaan');

    expect(Barang::find('B004')->stok)->toBe(32)
        ->and($penerimaan->fresh()->status_verifikasi)->toBe(StatusVerifikasi::Disetujui)
        ->and($kerugian->jumlah)->toBe(2)
        ->and($kerugian->nilai)->toBe(4_000)
        ->and(JejakPerubahan::where('aksi', 'tambah_stok_penerimaan')->first()->nilai_baru['stok'])->toBe(32)
        ->and(JejakPerubahan::where('tabel', 'penerimaan')->where('aksi', 'verifikasi')->exists())->toBeTrue();
});

test('penerimaan yang sudah diverifikasi tidak dapat diverifikasi ulang', function () {
    $this->seed();
    $penerimaan = Penerimaan::first();
    $pemilik = User::firstWhere('username', 'owner');

    $this->actingAs($pemilik)->post(route('penerimaan.setujui', $penerimaan));
    $this->actingAs($pemilik)->post(route('penerimaan.setujui', $penerimaan))->assertSessionHasErrors('penerimaan');

    expect(Barang::find('B004')->stok)->toBe(32);
});

test('penerimaan yang ditolak tidak mengubah stok', function () {
    $this->seed();
    $penerimaan = Penerimaan::first();

    $this->actingAs(User::firstWhere('username', 'owner'))
        ->post(route('penerimaan.tolak', $penerimaan), ['alasan' => 'Faktur tidak sesuai'])
        ->assertSessionHasNoErrors();

    expect($penerimaan->fresh()->status_verifikasi)->toBe(StatusVerifikasi::Ditolak)
        ->and(Barang::find('B004')->stok)->toBe(10)
        ->and(Kerugian::count())->toBe(0);
});
