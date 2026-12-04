<?php

namespace App\Http\Middleware;

use App\Enums\Peran;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi rute berdasarkan peran pengguna (aturan bisnis 10).
 * Contoh: ->middleware('peran:pemilik,admin_gudang')
 */
class PastikanPeran
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$daftarPeran): Response
    {
        $pengguna = $request->user();

        $diizinkan = array_map(fn (string $peran): Peran => Peran::from($peran), $daftarPeran);

        abort_unless($pengguna && $pengguna->aktif && $pengguna->hasPeran(...$diizinkan), 403, 'Akses Ditolak: Anda tidak memiliki wewenang untuk membuka modul ini');

        return $next($request);
    }
}
