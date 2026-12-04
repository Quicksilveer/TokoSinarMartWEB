<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JejakPerubahanController;
use App\Http\Controllers\Kasir\ReturKasirController;
use App\Http\Controllers\Kasir\ShiftKasirController;
use App\Http\Controllers\Kasir\TransaksiKasirController;
use App\Http\Controllers\KerugianController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\Pemasok\PortalPemasokController;
use App\Http\Controllers\PenerimaanController;
use App\Http\Controllers\PengeluaranKasController;
use App\Http\Controllers\PesananPembelianController;
use App\Http\Controllers\ReturController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\StokController;
use App\Http\Controllers\TransaksiController;
use App\Http\Controllers\UtangDagangController;
use App\Http\Controllers\VerifikasiPenerimaanController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    /* Kasir: transaksi penjualan, retur, buka/tutup shift (aturan 10). */
    Route::middleware('peran:kasir')->prefix('kasir')->name('kasir.')->group(function () {
        Route::get('/shift', [ShiftKasirController::class, 'show'])->name('shift');
        Route::post('/shift/buka', [ShiftKasirController::class, 'buka'])->name('shift.buka');
        Route::post('/shift/tutup', [ShiftKasirController::class, 'tutup'])->name('shift.tutup');

        Route::get('/transaksi', [TransaksiKasirController::class, 'index'])->name('transaksi.index');
        Route::get('/transaksi/baru', [TransaksiKasirController::class, 'create'])->name('transaksi.create');
        Route::post('/transaksi', [TransaksiKasirController::class, 'store'])->name('transaksi.store');

        Route::get('/retur', [ReturKasirController::class, 'index'])->name('retur.index');
        Route::get('/retur/baru', [ReturKasirController::class, 'create'])->name('retur.create');
        Route::post('/retur', [ReturKasirController::class, 'store'])->name('retur.store');
    });

    Route::get('/kasir/transaksi/{transaksi}/struk', [TransaksiKasirController::class, 'struk'])
        ->middleware('peran:kasir,pemilik')
        ->name('kasir.transaksi.struk');

    /* Pemasok: hanya pesanan restok, penerimaan, dan utang miliknya sendiri. */
    Route::middleware('peran:pemasok')->prefix('pemasok')->name('pemasok.')->group(function () {
        Route::get('/', [PortalPemasokController::class, 'index'])->name('beranda');
        Route::get('/pesanan/{pesanan}', [PortalPemasokController::class, 'pesanan'])->name('pesanan');
        Route::get('/penerimaan/{penerimaan}', [PortalPemasokController::class, 'penerimaan'])->name('penerimaan');
    });

    /* Admin Gudang & Pemilik: barang, stok, pengadaan (PO), penerimaan barang, utang dagang. */
    Route::middleware('peran:admin_gudang,pemilik')->group(function () {
        Route::resource('barang', BarangController::class)->except(['show', 'destroy']);
        Route::patch('/barang/{barang}/status', [BarangController::class, 'ubahStatus'])->name('barang.status');

        Route::get('/stok', [StokController::class, 'index'])->name('stok.index');

        Route::resource('pesanan', PesananPembelianController::class)->only(['index', 'create', 'store', 'show']);
        Route::post('/pesanan/{pesanan}/batalkan', [PesananPembelianController::class, 'batalkan'])->name('pesanan.batalkan');

        Route::resource('penerimaan', PenerimaanController::class)->only(['index', 'create', 'store', 'show']);

        Route::get('/utang-dagang', [UtangDagangController::class, 'index'])->name('utang.index');
        Route::post('/utang-dagang/{penerimaan}/lunasi', [UtangDagangController::class, 'lunasi'])->name('utang.lunasi');

        Route::get('/retur-pemasok', [KerugianController::class, 'index'])->name('kerugian.index');
    });

    /* Pemilik saja: verifikasi, transaksi, retur, shift, laporan, jejak perubahan. */
    Route::middleware('peran:pemilik')->group(function () {
        Route::post('/penerimaan/{penerimaan}/setujui', [VerifikasiPenerimaanController::class, 'setujui'])->name('penerimaan.setujui');
        Route::post('/penerimaan/{penerimaan}/tolak', [VerifikasiPenerimaanController::class, 'tolak'])->name('penerimaan.tolak');

        Route::get('/transaksi', [TransaksiController::class, 'index'])->name('transaksi.index');
        Route::get('/transaksi/{transaksi}', [TransaksiController::class, 'show'])->name('transaksi.show');
        Route::post('/transaksi/{transaksi}/tandai-duplikat', [TransaksiController::class, 'tandaiDuplikat'])->name('transaksi.tandai-duplikat');

        Route::get('/retur', [ReturController::class, 'index'])->name('retur.index');
        Route::get('/retur/{retur}', [ReturController::class, 'show'])->name('retur.show');
        Route::post('/retur/{retur}/setujui', [ReturController::class, 'setujui'])->name('retur.setujui');
        Route::post('/retur/{retur}/setujui-semua', [ReturController::class, 'setujuiSemua'])->name('retur.setujui-semua');
        Route::post('/retur/{retur}/tolak', [ReturController::class, 'tolak'])->name('retur.tolak');

        Route::get('/shift', [ShiftController::class, 'index'])->name('shift.index');
        Route::get('/shift/{shift}', [ShiftController::class, 'show'])->name('shift.show');
        Route::post('/pengeluaran-kas/{pengeluaran}/putuskan', [PengeluaranKasController::class, 'putuskan'])->name('pengeluaran.putuskan');

        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/ekspor', [LaporanController::class, 'ekspor'])->name('laporan.ekspor');
        Route::get('/jejak-perubahan', [JejakPerubahanController::class, 'index'])->name('jejak.index');
    });
});
