<?php

use App\Enums\StatusPesanan;
use App\Enums\StatusVerifikasi;
use App\Models\Barang;
use App\Models\Kerugian;
use App\Models\Penerimaan;
use App\Models\PengeluaranKas;
use App\Models\PesananPembelian;
use App\Models\Retur;
use App\Models\Shift;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Support\Str;

/*
 * Pengujian yang dipetakan ke Lembar UAT Aplikasi Kasir, kolom "Website (Pemweb 2)".
 */

beforeEach(function () {
    $this->seed();
    $this->owner = User::firstWhere('username', 'owner');
    $this->gudang = User::firstWhere('username', 'gudang1');
    $this->kasir = User::firstWhere('username', 'kasir1');
});

/**
 * @return array<string, mixed>
 */
function strukBukti1(array $tambahan = []): array
{
    return $tambahan + [
        'kunci_idempoten' => (string) Str::uuid(),
        'item' => [
            ['kode_barang' => 'B001', 'jumlah' => 1],
            ['kode_barang' => 'B002', 'jumlah' => 2],
            ['kode_barang' => 'B003', 'jumlah' => 3],
        ],
        'metode_bayar' => 'tunai',
        'nominal_bayar' => 120_000,
    ];
}

test('UAT 1-3: login kasir1, gudang1, dan owner membuka menu sesuai peran', function () {
    foreach (['kasir1' => 'kasir.shift', 'gudang1' => 'pesanan.index', 'owner' => 'laporan.index'] as $username => $rute) {
        $this->post(route('login.store'), ['username' => $username, 'password' => 'password'])->assertRedirect(route('dashboard'));
        $this->get(route($rute))->assertOk();
        $this->post(route('logout'));
    }

    $this->actingAs($this->kasir)->get(route('kasir.transaksi.index'))->assertOk();
    $this->actingAs($this->gudang)->get(route('kasir.transaksi.create'))->assertForbidden();
    $this->actingAs($this->gudang)->get(route('laporan.index'))->assertForbidden();
});

test('UAT 4: kasir yang membuka URL master barang atau laporan mendapat pesan Akses Ditolak', function () {
    $this->actingAs($this->kasir)->get(route('barang.index'))
        ->assertForbidden()
        ->assertSee('Akses Ditolak: Anda tidak memiliki wewenang untuk membuka modul ini');

    $this->actingAs($this->kasir)->get(route('laporan.index'))->assertForbidden();
});

test('UAT 5-6: barang baru dengan barcode unik tersimpan dan barcode ganda ditolak', function () {
    $data = ['kode' => '8991001', 'nama' => 'Biskuit Roma', 'kategori' => 'Makanan Ringan', 'satuan' => 'Pcs', 'harga_beli' => 6_000, 'stok' => 50];

    $this->actingAs($this->gudang)->post(route('barang.store'), $data)->assertSessionHasNoErrors();
    expect(Barang::find('8991001')->stok)->toBe(50);

    $this->actingAs($this->gudang)->post(route('barang.store'), $data)
        ->assertSessionHasErrors(['kode' => 'Kode barcode sudah digunakan']);
});

test('UAT 7: harga jual Rp5.500 ditolak, Rp7.500 dan stok minimum 10 tersimpan', function () {
    $barang = Barang::factory()->create(['kode' => '8991001', 'harga_beli' => 6_000, 'harga_jual' => 6_000]);
    $data = ['nama' => 'Biskuit Roma', 'kategori' => 'Makanan Ringan', 'satuan' => 'Pcs', 'harga_beli' => 6_000, 'stok_minimum' => 10];

    $this->actingAs($this->owner)->put(route('barang.update', $barang), $data + ['harga_jual' => 5_500])->assertSessionHasErrors('harga_jual');
    $this->actingAs($this->owner)->put(route('barang.update', $barang), $data + ['harga_jual' => 7_500])->assertSessionHasNoErrors();

    expect($barang->fresh())->harga_jual->toBe(7_500)->stok_minimum->toBe(10);
});

test('UAT 8: harga baru tidak mengubah transaksi lama dan barang nonaktif tidak tampil di kasir', function () {
    $this->actingAs($this->owner)->put(route('barang.update', 'B003'), [
        'nama' => 'Teh Botol', 'kategori' => 'Minuman', 'satuan' => 'botol', 'harga_beli' => 3_800, 'harga_jual' => 5_500, 'stok_minimum' => 24,
    ])->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->patch(route('barang.status', 'B005'), ['aktif' => 0, 'alasan' => 'Diskontinu']);

    expect(Transaksi::firstWhere('no_transaksi', 'TRX-20261205-0007')->detail()->firstWhere('kode_barang', 'B003')->harga_satuan)->toBe(5_000);

    $this->actingAs($this->kasir)->post(route('kasir.shift.buka'), ['jenis_shift' => 1, 'modal_awal' => 200_000]);
    $this->actingAs($this->kasir)->get(route('kasir.transaksi.create'))
        ->assertOk()
        ->assertSee('Teh Botol')
        ->assertDontSee('Gula 1 kg');
});

test('UAT 9: peringatan stok menipis memakai batas stok <= minimum', function () {
    Barang::find('B001')->update(['stok' => 10]);

    $this->actingAs($this->gudang)->get(route('stok.index', ['menipis' => 1]))
        ->assertSee('Beras 5 kg')
        ->assertSee('Air Mineral 600 ml')
        ->assertSee('Gula 1 kg');
});

test('UAT 10: PO diterbitkan dengan nomor otomatis dan status Menunggu Penerimaan', function () {
    $this->travelTo('2026-12-08 09:00:00');

    $this->actingAs($this->gudang)->post(route('pesanan.store'), [
        'pemasok_id' => 2,
        'item' => [['kode_barang' => 'B005', 'jumlah' => 20]],
    ])->assertSessionHasNoErrors();

    $pesanan = PesananPembelian::latest('id')->first();

    expect($pesanan->no_po)->toBe('PO-20261208-0001')
        ->and($pesanan->status)->toBe(StatusPesanan::MenungguPenerimaan);
});

test('UAT 11-12: penerimaan 22 baik + 2 penyok menunggu, lalu owner setujui: stok +22, 2 botol ke retur pemasok, PO diterima', function () {
    $penerimaan = Penerimaan::first();
    expect($penerimaan->status_verifikasi)->toBe(StatusVerifikasi::Menunggu)
        ->and(Barang::find('B004')->stok)->toBe(10);

    $this->actingAs($this->owner)->post(route('penerimaan.setujui', $penerimaan), ['keputusan' => 'retur']);

    expect(Barang::find('B004')->stok)->toBe(32)
        ->and($penerimaan->pesananPembelian->fresh()->status)->toBe(StatusPesanan::Diterima)
        ->and(Kerugian::firstWhere('sumber', 'penerimaan')->jumlah)->toBe(2);

    $this->actingAs($this->gudang)->get(route('kerugian.index'))->assertSee('Retur ke pemasok (CV Tirta Segar)');
});

test('UAT 13: utang dagang tanpa tanggal memakai jatuh tempo 30 hari dan tampil di kartu utang', function () {
    $this->actingAs($this->gudang)->post(route('penerimaan.store'), [
        'no_faktur' => 'F-UTANG-1', 'pemasok_id' => 3, 'tanggal' => '2026-12-01', 'status_bayar' => 'utang',
        'item' => [['kode_barang' => 'B005', 'jumlah_faktur' => 10, 'jumlah_baik' => 10, 'jumlah_rusak' => 0]],
    ])->assertSessionHasNoErrors();

    expect(Penerimaan::firstWhere('no_faktur', 'F-UTANG-1')->jatuh_tempo->toDateString())->toBe('2026-12-31');

    $this->actingAs($this->gudang)->get(route('utang.index'))->assertSee('F-UTANG-1')->assertSee('Rp140.000');
});

test('nilai utang hanya menghitung barang baik, sama dengan aplikasi desktop', function () {
    $this->actingAs($this->gudang)->post(route('penerimaan.store'), [
        'no_faktur' => 'F-UTANG-2', 'pemasok_id' => 3, 'tanggal' => '2026-12-01', 'status_bayar' => 'utang',
        'item' => [['kode_barang' => 'B005', 'jumlah_faktur' => 10, 'jumlah_baik' => 8, 'jumlah_rusak' => 2, 'catatan' => '2 bungkus sobek']],
    ])->assertSessionHasNoErrors();

    $this->actingAs($this->gudang)->get(route('utang.index'))
        ->assertSee('F-UTANG-2')
        ->assertSeeInOrder(['F-UTANG-2', 'Rp112.000', 'Rp28.000']);
});

test('pesan validasi tampil dalam bahasa Indonesia', function () {
    $this->actingAs($this->kasir)->post(route('kasir.shift.buka'), ['jenis_shift' => 1])
        ->assertSessionHasErrors(['modal_awal' => 'Modal awal wajib diisi.']);
});

test('UAT 14: kasir membuka shift dengan modal Rp200.000 dan tidak bisa membuka shift kedua', function () {
    $this->actingAs($this->kasir)->post(route('kasir.shift.buka'), ['jenis_shift' => 1, 'modal_awal' => 200_000])->assertSessionHasNoErrors();
    $this->actingAs($this->kasir)->post(route('kasir.shift.buka'), ['jenis_shift' => 2, 'modal_awal' => 100_000])->assertSessionHasErrors('jenis_shift');

    expect(Shift::where('kasir_id', $this->kasir->id)->whereNull('waktu_tutup')->count())->toBe(1);
});

test('UAT 15-20: transaksi Bukti 1 dihitung diskon 5%, kembalian Rp6.950, nomor berurutan, dan stok terpotong', function () {
    $this->travelTo('2026-12-05 15:00:00');
    $this->actingAs($this->kasir)->post(route('kasir.shift.buka'), ['jenis_shift' => 2, 'modal_awal' => 200_000]);

    $this->actingAs($this->kasir)->post(route('kasir.transaksi.store'), strukBukti1(['nominal_bayar' => 100_000]))
        ->assertSessionHasErrors('nominal_bayar');

    $this->actingAs($this->kasir)->post(route('kasir.transaksi.store'), strukBukti1())->assertSessionHasNoErrors();

    $transaksi = Transaksi::latest('id')->first();

    expect($transaksi)
        ->no_transaksi->toBe('TRX-20261205-0009')
        ->subtotal->toBe(119_000)
        ->diskon->toBe(5_950)
        ->total->toBe(113_050)
        ->kembalian->toBe(6_950)
        ->and(Barang::find('B001')->stok)->toBe(39)
        ->and(Barang::find('B003')->stok)->toBe(117);

    $this->actingAs($this->kasir)->get(route('kasir.transaksi.struk', $transaksi))
        ->assertOk()->assertSee('TOTAL')->assertSee('113.050')->assertSee('6.950');
});

test('UAT 17: transaksi melebihi stok ditolak dan stok tidak berubah', function () {
    $this->actingAs($this->kasir)->post(route('kasir.shift.buka'), ['jenis_shift' => 1, 'modal_awal' => 200_000]);

    $this->actingAs($this->kasir)->post(route('kasir.transaksi.store'), strukBukti1(['item' => [['kode_barang' => 'B005', 'jumlah' => 9]], 'nominal_bayar' => 200_000]))
        ->assertSessionHasErrors(['item' => 'Jumlah melebihi stok yang tersedia: Gula 1 kg (diminta 9, stok 8).']);

    expect(Barang::find('B005')->stok)->toBe(8);
});

test('UAT 21: pembayaran QRIS wajib nomor referensi dan tersimpan lunas', function () {
    $this->actingAs($this->kasir)->post(route('kasir.shift.buka'), ['jenis_shift' => 1, 'modal_awal' => 200_000]);
    $data = strukBukti1(['metode_bayar' => 'qris', 'nominal_bayar' => null]);

    $this->actingAs($this->kasir)->post(route('kasir.transaksi.store'), $data)->assertSessionHasErrors('referensi_bayar');
    $this->actingAs($this->kasir)->post(route('kasir.transaksi.store'), ['referensi_bayar' => 'QRIS-889900'] + $data)->assertSessionHasNoErrors();

    expect(Transaksi::latest('id')->first())
        ->referensi_bayar->toBe('QRIS-889900')
        ->nominal_bayar->toBe(113_050)
        ->status->value->toBe('lunas');
});

test('UAT 23: kiriman ulang dengan kunci idempoten sama hanya tersimpan sekali (web dan API sinkronisasi)', function () {
    $this->actingAs($this->kasir)->post(route('kasir.shift.buka'), ['jenis_shift' => 1, 'modal_awal' => 200_000]);
    $data = strukBukti1();
    $jumlahAwal = Transaksi::count();

    $this->actingAs($this->kasir)->post(route('kasir.transaksi.store'), $data);
    $this->actingAs($this->kasir)->post(route('kasir.transaksi.store'), $data);
    expect(Transaksi::count())->toBe($jumlahAwal + 1);

    $muatan = strukBukti1(['kunci_idempoten' => 'desktop-rina-0007']);
    $header = ['Authorization' => 'Basic '.base64_encode('kasir1:password')];

    $this->postJson(route('api.sinkron.transaksi'), $muatan, $header)->assertCreated()->assertJsonPath('sudah_ada', false);
    $this->postJson(route('api.sinkron.transaksi'), $muatan, $header)->assertOk()->assertJsonPath('sudah_ada', true);

    expect(Transaksi::count())->toBe($jumlahAwal + 2)
        ->and(Barang::find('B001')->stok)->toBe(38);

    $this->postJson(route('api.sinkron.transaksi'), $muatan, ['Authorization' => 'Basic '.base64_encode('kasir1:salah')])->assertUnauthorized();
});

test('UAT 24: retur dengan struk dalam 2 hari diterima, hari ke-3 atau tanpa struk ditolak', function () {
    $data = ['no_transaksi' => 'TRX-20261205-0007', 'tindakan' => 'uang_kembali', 'barang' => [['kode_barang' => 'B002', 'jumlah' => 1, 'alasan' => 'rusak', 'layak_jual' => 0]]];

    $this->travelTo('2026-12-06 10:00:00');
    $this->actingAs($this->kasir)->post(route('kasir.retur.store'), $data)->assertSessionHasNoErrors();
    expect(Retur::latest('id')->first())->status->toBe(StatusVerifikasi::Menunggu)->nilai_pengembalian->toBe(17_100);

    $this->actingAs($this->kasir)->post(route('kasir.retur.store'), ['no_transaksi' => 'TRX-TIDAK-ADA'] + $data)->assertSessionHasErrors('no_transaksi');

    $this->travelTo('2026-12-08 08:00:00');
    $this->actingAs($this->kasir)->post(route('kasir.retur.store'), $data)->assertSessionHasErrors('no_transaksi');
});

test('UAT 24: satu struk bisa diretur beberapa barang sekaligus', function () {
    $this->travelTo('2026-12-06 10:00:00');
    $jumlahAwal = Retur::count();
    $detail = Transaksi::firstWhere('no_transaksi', 'TRX-20261205-0007')->detail;

    $barang = $detail->map(fn ($d) => ['kode_barang' => $d->kode_barang, 'jumlah' => 1, 'alasan' => 'salah_beli', 'layak_jual' => 1])->all();
    $barang[] = ['kode_barang' => $detail->first()->kode_barang, 'jumlah' => 0, 'alasan' => 'rusak', 'layak_jual' => 0];

    $this->actingAs($this->kasir)->post(route('kasir.retur.store'), [
        'no_transaksi' => 'TRX-20261205-0007', 'tindakan' => 'uang_kembali', 'barang' => $barang,
    ])->assertSessionHasNoErrors();

    expect(Retur::count())->toBe($jumlahAwal + $detail->count());

    $this->actingAs($this->kasir)->post(route('kasir.retur.store'), [
        'no_transaksi' => 'TRX-20261205-0007', 'tindakan' => 'uang_kembali',
        'barang' => [['kode_barang' => 'B002', 'jumlah' => 0, 'alasan' => 'rusak', 'layak_jual' => 0]],
    ])->assertSessionHasErrors('barang');
});

test('UAT 26: tutup shift merekap penjualan, menghitung selisih, dan mengunci shift', function () {
    $this->actingAs($this->kasir)->post(route('kasir.shift.buka'), ['jenis_shift' => 1, 'modal_awal' => 200_000]);
    $this->actingAs($this->kasir)->post(route('kasir.transaksi.store'), strukBukti1());

    $this->actingAs($this->kasir)->post(route('kasir.shift.tutup'), [
        'uang_fisik' => 308_050,
        'pengeluaran' => [['nominal' => 5_000, 'keperluan' => 'Beli plastik, izin owner via telepon']],
    ])->assertSessionHasNoErrors();

    $shift = Shift::latest('id')->first();

    expect($shift)->terkunci->toBeTrue()->selisih->toBe(-5_000)
        ->and($shift->pengeluaranKas()->first()->status)->toBe(StatusVerifikasi::Menunggu);

    $this->actingAs($this->kasir)->post(route('kasir.shift.tutup'), ['uang_fisik' => 1])->assertNotFound();
});

test('Bukti 5: setelah duplikat dikeluarkan dan pengeluaran Rp5.000 disetujui owner, kas shift Rina cocok', function () {
    $pengeluaran = PengeluaranKas::first();

    $this->actingAs($this->owner)->post(route('pengeluaran.putuskan', $pengeluaran), ['keputusan' => 'disetujui', 'alasan' => 'Klarifikasi: beli kantong plastik pukul 11.00'])
        ->assertRedirect(route('shift.show', $pengeluaran->shift_id));

    $this->actingAs($this->owner)->get(route('shift.show', $pengeluaran->shift_id))
        ->assertSee('Kas sudah cocok');
});

test('UAT 27-28: laporan menampilkan omzet, metode bayar, grafik terlaris, laba per barang, dan dapat diekspor', function () {
    $this->actingAs($this->owner)->get(route('laporan.index', ['periode' => 'bulanan', 'tanggal' => '2026-12-05']))
        ->assertOk()
        ->assertSee('Barang paling laku')
        ->assertSee('Untung per barang')
        ->assertSee('Rp226.100');

    $respons = $this->actingAs($this->owner)->get(route('laporan.ekspor', ['periode' => 'bulanan', 'tanggal' => '2026-12-05']));
    $respons->assertOk()->assertDownload('laporan-bulanan-20261201-20261231.csv');

    expect($respons->streamedContent())->toContain('Beras 5 kg')->toContain('Laba kotor');

    $this->actingAs($this->gudang)->get(route('laporan.ekspor'))->assertForbidden();
});

test('Diagram aktivitas penerimaan: faktur tanpa selisih dan tanpa rusak langsung menambah stok', function () {
    $this->actingAs($this->gudang)->post(route('penerimaan.store'), [
        'no_faktur' => 'F-COCOK-1', 'pemasok_id' => 2, 'tanggal' => '2026-12-04', 'status_bayar' => 'tunai',
        'item' => [['kode_barang' => 'B005', 'jumlah_faktur' => 12, 'jumlah_baik' => 12, 'jumlah_rusak' => 0]],
    ])->assertSessionHasNoErrors();

    expect(Penerimaan::firstWhere('no_faktur', 'F-COCOK-1')->status_verifikasi)->toBe(StatusVerifikasi::Disetujui)
        ->and(Barang::find('B005')->stok)->toBe(20);
});

test('Use case Beri diskon khusus: hanya jalan dengan izin username dan password pemilik', function () {
    $this->actingAs($this->kasir)->post(route('kasir.shift.buka'), ['jenis_shift' => 1, 'modal_awal' => 200_000]);

    $this->actingAs($this->kasir)->post(route('kasir.transaksi.store'), strukBukti1(['diskon_khusus' => 3_050, 'otorisasi_username' => 'owner', 'otorisasi_password' => 'salah']))
        ->assertSessionHasErrors('otorisasi_username');
    $this->actingAs($this->kasir)->post(route('kasir.transaksi.store'), strukBukti1(['diskon_khusus' => 3_050, 'otorisasi_username' => 'kasir1', 'otorisasi_password' => 'password']))
        ->assertSessionHasErrors('otorisasi_username');

    $this->actingAs($this->kasir)->post(route('kasir.transaksi.store'), strukBukti1(['diskon_khusus' => 3_050, 'otorisasi_username' => 'owner', 'otorisasi_password' => 'password']))
        ->assertSessionHasNoErrors();

    expect(Transaksi::latest('id')->first())->diskon->toBe(9_000)->total->toBe(110_000);
});

test('Diagram aktivitas retur: uang kembali yang disetujui tercatat sebagai kas keluar di shift kasir', function () {
    $this->travelTo('2026-12-06 10:00:00');
    $this->actingAs($this->kasir)->post(route('kasir.shift.buka'), ['jenis_shift' => 1, 'modal_awal' => 200_000]);
    $this->actingAs($this->kasir)->post(route('kasir.retur.store'), [
        'no_transaksi' => 'TRX-20261205-0007', 'tindakan' => 'uang_kembali',
        'barang' => [['kode_barang' => 'B003', 'jumlah' => 1, 'alasan' => 'rusak', 'layak_jual' => 0]],
    ]);

    $this->actingAs($this->owner)->post(route('retur.setujui', Retur::latest('id')->first()), ['layak_jual' => 0]);

    $shift = Shift::where('kasir_id', $this->kasir->id)->whereNull('waktu_tutup')->first();
    expect($shift->pengeluaranKas()->first())->nominal->toBe(4_750)->status->toBe(StatusVerifikasi::Disetujui);

    $this->actingAs($this->kasir)->post(route('kasir.shift.tutup'), ['uang_fisik' => 195_250]);
    expect($shift->fresh()->selisih)->toBe(0);
});

test('Diagram aktivitas retur: tukar barang rusak mengurangi stok untuk barang pengganti', function () {
    $this->travelTo('2026-12-06 10:00:00');
    $stokAwal = Barang::find('B003')->stok;

    $this->actingAs($this->kasir)->post(route('kasir.retur.store'), [
        'no_transaksi' => 'TRX-20261205-0007', 'tindakan' => 'tukar_barang',
        'barang' => [['kode_barang' => 'B003', 'jumlah' => 1, 'alasan' => 'rusak', 'layak_jual' => 0]],
    ])->assertSessionHasNoErrors();

    $this->actingAs($this->owner)->post(route('retur.setujui', Retur::latest('id')->first()), ['layak_jual' => 0])->assertSessionHasNoErrors();

    expect(Barang::find('B003')->stok)->toBe($stokAwal - 1);
});

test('UAT 24: retur 3 barang dari satu struk bisa disetujui pemilik sekaligus', function () {
    $this->travelTo('2026-12-06 10:00:00');
    $this->actingAs($this->kasir)->post(route('kasir.shift.buka'), ['jenis_shift' => 1, 'modal_awal' => 200_000]);
    $detail = Transaksi::firstWhere('no_transaksi', 'TRX-20261205-0007')->detail->take(3);

    $this->actingAs($this->kasir)->post(route('kasir.retur.store'), [
        'no_transaksi' => 'TRX-20261205-0007', 'tindakan' => 'uang_kembali',
        'barang' => $detail->map(fn ($d) => ['kode_barang' => $d->kode_barang, 'jumlah' => 1, 'alasan' => 'rusak', 'layak_jual' => 0])->all(),
    ])->assertSessionHasNoErrors();

    $retur = Retur::where('status', StatusVerifikasi::Menunggu)->latest('id')->first();

    $this->actingAs($this->owner)->get(route('retur.show', $retur))->assertOk()->assertSee('Setujui semua');
    $this->actingAs($this->owner)->post(route('retur.setujui-semua', $retur))->assertSessionHasNoErrors();

    expect(Retur::where('transaksi_id', $retur->transaksi_id)->where('status', StatusVerifikasi::Menunggu)->count())->toBe(0)
        ->and(PengeluaranKas::where('keperluan', 'like', 'Uang kembali retur%')->count())->toBe(3);

    $this->actingAs($this->kasir)->post(route('retur.setujui-semua', $retur))->assertForbidden();
});

test('Diagram aktivitas kirim ulang: server memakai nomor transaksi dari kasir', function () {
    $this->actingAs($this->kasir)->post(route('kasir.shift.buka'), ['jenis_shift' => 1, 'modal_awal' => 200_000]);
    $header = ['Authorization' => 'Basic '.base64_encode('kasir1:password')];

    $this->postJson(route('api.sinkron.transaksi'), strukBukti1(['kunci_idempoten' => 'desktop-uji-0031', 'no_transaksi' => 'TRX-20261204-0031']), $header)
        ->assertCreated()->assertJsonPath('no_transaksi', 'TRX-20261204-0031');

    $this->postJson(route('api.sinkron.transaksi'), strukBukti1(['kunci_idempoten' => 'desktop-lain-0031', 'no_transaksi' => 'TRX-20261204-0031']), $header)
        ->assertUnprocessable();
});
