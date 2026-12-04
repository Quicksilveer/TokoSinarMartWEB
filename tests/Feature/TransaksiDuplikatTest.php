<?php

use App\Enums\StatusTransaksi;
use App\Models\JejakPerubahan;
use App\Models\Transaksi;
use App\Models\User;
use App\Services\DeteksiDuplikat;
use Illuminate\Support\Facades\DB;

test('transaksi 0008 ditandai diduga duplikat dari 0007', function () {
    $this->seed();

    $this->actingAs(User::firstWhere('username', 'owner'))
        ->get(route('transaksi.index', ['hanya_duplikat' => 1]))
        ->assertOk()
        ->assertSee('TRX-20261205-0008')
        ->assertSee('Diduga dobel dari TRX-20261205-0007');
});

test('penandaan duplikat wajib beralasan dan tercatat di jejak tanpa mengubah isi transaksi', function () {
    $this->seed();
    $pemilik = User::firstWhere('username', 'owner');
    $transaksi = Transaksi::firstWhere('no_transaksi', 'TRX-20261205-0008');

    $this->actingAs($pemilik)
        ->post(route('transaksi.tandai-duplikat', $transaksi), ['alasan' => ''])
        ->assertSessionHasErrors('alasan');

    $this->actingAs($pemilik)
        ->post(route('transaksi.tandai-duplikat', $transaksi), ['alasan' => 'Kiriman ganda saat jaringan putus; struk fisik hanya satu.'])
        ->assertRedirect(route('transaksi.show', $transaksi));

    $transaksi->refresh();
    $jejak = JejakPerubahan::firstWhere('aksi', 'tandai_duplikat');

    expect($transaksi->status)->toBe(StatusTransaksi::Duplikat)
        ->and($transaksi->total)->toBe(113_050)
        ->and($jejak->pengguna_id)->toBe($pemilik->id)
        ->and($jejak->alasan)->toContain('Kiriman ganda');
});

test('transaksi lunas tidak dapat dihapus atau diubah', function () {
    $this->seed();
    $transaksi = Transaksi::firstWhere('no_transaksi', 'TRX-20261205-0007');
    $pemilik = User::firstWhere('username', 'owner');

    $this->actingAs($pemilik)->delete("/transaksi/{$transaksi->id}")->assertMethodNotAllowed();
    $this->actingAs($pemilik)->put("/transaksi/{$transaksi->id}", ['total' => 1])->assertMethodNotAllowed();

    expect(fn () => $transaksi->update(['total' => 1]))->toThrow(LogicException::class)
        ->and(fn () => $transaksi->delete())->toThrow(LogicException::class)
        ->and($transaksi->fresh()->total)->toBe(113_050);
});

test('transaksi yang ditandai duplikat tidak dihitung di dashboard', function () {
    $this->seed();
    $pemilik = User::firstWhere('username', 'owner');

    $this->actingAs($pemilik)
        ->get(route('dashboard', ['tanggal' => '2026-12-05']))
        ->assertSee('Rp226.100')
        ->assertSee('1 diduga dobel.');

    $this->actingAs($pemilik)->post(route('transaksi.tandai-duplikat', Transaksi::firstWhere('no_transaksi', 'TRX-20261205-0008')), [
        'alasan' => 'Kiriman ganda saat jaringan putus.',
    ]);

    $this->actingAs($pemilik)
        ->get(route('dashboard', ['tanggal' => '2026-12-05']))
        ->assertSee('Rp113.050')
        ->assertDontSee('Rp226.100');
});

test('transaksi dengan isi sama tetapi metode bayar berbeda tidak dianggap duplikat', function () {
    $this->seed();
    DB::table('transaksi')->where('no_transaksi', 'TRX-20261205-0008')->update(['metode_bayar' => 'qris']);

    $this->actingAs(User::firstWhere('username', 'owner'))
        ->get(route('transaksi.index', ['hanya_duplikat' => 1]))
        ->assertOk()
        ->assertDontSee('TRX-20261205-0008');
});

test('transaksi dengan waktu sama ditandai berurutan menurut id', function () {
    $this->seed();
    $asli = Transaksi::firstWhere('no_transaksi', 'TRX-20261205-0007');
    DB::table('transaksi')->where('no_transaksi', 'TRX-20261205-0008')->update(['waktu' => $asli->waktu]);

    $tersangka = app(DeteksiDuplikat::class)->temukan(Transaksi::with('detail')->where('shift_id', $asli->shift_id)->get()->reverse());

    expect($tersangka->keys()->all())->toBe([Transaksi::firstWhere('no_transaksi', 'TRX-20261205-0008')->id])
        ->and($tersangka->first()->no_transaksi)->toBe('TRX-20261205-0007');
});
