<?php

use App\Models\Barang;
use App\Models\JejakPerubahan;
use App\Models\User;

test('admin gudang menambah barang dan harga jual mengikuti harga beli sampai ditetapkan pemilik', function () {
    $this->actingAs(User::factory()->adminGudang()->create())
        ->post(route('barang.store'), [
            'kode' => 'B006', 'nama' => 'Sabun Mandi', 'kategori' => 'Perlengkapan Mandi',
            'satuan' => 'pcs', 'harga_beli' => 3_000, 'stok' => 30,
        ])
        ->assertRedirect(route('barang.index'));

    $barang = Barang::find('B006');

    expect($barang->harga_jual)->toBe(3_000)
        ->and($barang->stok)->toBe(30)
        ->and(JejakPerubahan::where('tabel', 'barang')->where('aksi', 'tambah')->exists())->toBeTrue();
});

test('kode barang harus unik', function () {
    Barang::factory()->create(['kode' => 'B001']);

    $this->actingAs(User::factory()->adminGudang()->create())
        ->post(route('barang.store'), [
            'kode' => 'B001', 'nama' => 'Duplikat', 'kategori' => 'Sembako',
            'satuan' => 'pcs', 'harga_beli' => 1_000, 'stok' => 1,
        ])
        ->assertSessionHasErrors('kode');
});

test('admin gudang tidak boleh menetapkan harga jual atau stok minimum', function () {
    $this->actingAs(User::factory()->adminGudang()->create())
        ->post(route('barang.store'), [
            'kode' => 'B007', 'nama' => 'Kopi', 'kategori' => 'Minuman', 'satuan' => 'sachet',
            'harga_beli' => 1_000, 'harga_jual' => 1_500, 'stok_minimum' => 5, 'stok' => 10,
        ])
        ->assertSessionHasErrors(['harga_jual', 'stok_minimum']);

    expect(Barang::find('B007'))->toBeNull();
});

test('harga jual di bawah harga beli ditolak kecuali disetujui pemilik', function () {
    $pemilik = User::factory()->pemilik()->create();
    $barang = Barang::factory()->create(['harga_beli' => 10_000, 'harga_jual' => 12_000]);
    $data = ['nama' => $barang->nama, 'kategori' => $barang->kategori, 'satuan' => $barang->satuan, 'harga_beli' => 10_000, 'harga_jual' => 9_000, 'stok_minimum' => 5];

    $this->actingAs($pemilik)->put(route('barang.update', $barang), $data)->assertSessionHasErrors('harga_jual');
    expect($barang->fresh()->harga_jual)->toBe(12_000);

    $this->actingAs($pemilik)
        ->put(route('barang.update', $barang), $data + ['harga_di_bawah_beli_disetujui' => 1, 'alasan' => 'Cuci gudang'])
        ->assertSessionHasNoErrors();

    expect($barang->fresh()->harga_jual)->toBe(9_000)
        ->and(JejakPerubahan::where('aksi', 'ubah')->latest('id')->first()->alasan)->toBe('Cuci gudang');
});

test('stok tidak dapat diubah langsung melalui form barang', function () {
    $barang = Barang::factory()->create(['stok' => 10]);

    $this->actingAs(User::factory()->adminGudang()->create())
        ->put(route('barang.update', $barang), [
            'nama' => $barang->nama, 'kategori' => $barang->kategori, 'satuan' => $barang->satuan,
            'harga_beli' => $barang->harga_beli, 'stok' => 999,
        ])
        ->assertSessionHasErrors('stok');

    expect($barang->fresh()->stok)->toBe(10);
});

test('barang dinonaktifkan, bukan dihapus, dan alasannya dicatat', function () {
    $barang = Barang::factory()->create();
    $admin = User::factory()->adminGudang()->create();

    $this->actingAs($admin)->delete("/barang/{$barang->kode}")->assertMethodNotAllowed();

    $this->actingAs($admin)
        ->patch(route('barang.status', $barang), ['aktif' => 0, 'alasan' => 'Tidak dijual lagi'])
        ->assertRedirect();

    expect($barang->fresh()->aktif)->toBeFalse()
        ->and(Barang::find($barang->kode))->not->toBeNull()
        ->and(JejakPerubahan::where('aksi', 'nonaktifkan')->first()->alasan)->toBe('Tidak dijual lagi');
});

test('daftar stok menandai barang di bawah stok minimum', function () {
    $this->seed();

    $this->actingAs(User::firstWhere('username', 'gudang1'))
        ->get(route('stok.index', ['menipis' => 1]))
        ->assertOk()
        ->assertSee('Air Mineral 600 ml')
        ->assertSee('Gula 1 kg')
        ->assertDontSee('Beras 5 kg')
        ->assertSee('2 barang', false);
});
