<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

test('pengguna dapat login dengan password yang tersimpan ter-hash', function () {
    $pengguna = User::factory()->adminGudang()->create(['username' => 'gudang']);

    expect($pengguna->password_hash)->not->toBe('password')
        ->and(Hash::check('password', $pengguna->password_hash))->toBeTrue();

    $this->post(route('login.store'), ['username' => 'gudang', 'password' => 'password'])
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($pengguna);
});

test('login gagal dengan password salah', function () {
    User::factory()->pemilik()->create(['username' => 'pemilik']);

    $this->from(route('login'))
        ->post(route('login.store'), ['username' => 'pemilik', 'password' => 'salah'])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('username');

    $this->assertGuest();
});

test('akun nonaktif tidak dapat login', function () {
    User::factory()->kasir()->nonaktif()->create(['username' => 'lama']);

    $this->post(route('login.store'), ['username' => 'lama', 'password' => 'password'])
        ->assertSessionHasErrors('username');

    $this->assertGuest();
});

test('login dibatasi setelah lima kali percobaan gagal', function () {
    $this->freezeTime();
    User::factory()->pemilik()->create(['username' => 'pemilik']);

    foreach (range(1, 5) as $percobaan) {
        $this->post(route('login.store'), ['username' => 'pemilik', 'password' => 'salah']);
    }

    $this->post(route('login.store'), ['username' => 'pemilik', 'password' => 'password'])
        ->assertSessionHasErrors(['username' => 'Terlalu banyak percobaan login. Coba lagi dalam 60 detik.']);

    $this->assertGuest();
});

test('logout mengakhiri sesi', function () {
    $this->actingAs(User::factory()->pemilik()->create())
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('akun buatan aplikasi desktop dengan hash SHA-256 dapat login tanpa hash-nya diubah', function () {
    $hashDesktop = hash('sha256', 'rahasia-desktop');
    $pengguna = User::factory()->kasir()->create(['username' => 'rina']);
    DB::table('pengguna')->where('id', $pengguna->id)->update(['password_hash' => $hashDesktop]);

    $this->post(route('login.store'), ['username' => 'rina', 'password' => 'salah'])->assertSessionHasErrors('username');
    $this->post(route('login.store'), ['username' => 'rina', 'password' => 'rahasia-desktop'])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($pengguna);
    expect(DB::table('pengguna')->where('id', $pengguna->id)->value('password_hash'))->toBe($hashDesktop);
});
