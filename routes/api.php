<?php

use App\Http\Controllers\Api\SinkronTransaksiController;
use App\Http\Middleware\AutentikasiDasarApi;
use Illuminate\Support\Facades\Route;

/* Sinkronisasi transaksi dari aplikasi kasir desktop (offline-to-online). */
Route::middleware([AutentikasiDasarApi::class, 'peran:kasir', 'throttle:60,1'])->group(function () {
    Route::post('/sinkron/transaksi', SinkronTransaksiController::class)->name('api.sinkron.transaksi');
});
