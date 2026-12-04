<?php

namespace App\Http\Controllers\Api;

use App\Enums\MetodeBayar;
use App\Http\Controllers\Controller;
use App\Models\Transaksi;
use App\Services\KelolaShift;
use App\Services\SimpanTransaksi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Endpoint sinkronisasi transaksi dari aplikasi kasir desktop (Bukti 2, UAT 23).
 * Kiriman ulang dengan kunci idempoten yang sama tidak membuat transaksi baru.
 */
class SinkronTransaksiController extends Controller
{
    public function __invoke(Request $request, KelolaShift $kelolaShift, SimpanTransaksi $simpanTransaksi): JsonResponse
    {
        $validated = $request->validate([
            'kunci_idempoten' => ['required', 'string', 'min:8', 'max:100'],
            'no_transaksi' => ['nullable', 'string', 'regex:/^TRX-\d{8}-\d{4}$/'],
            'waktu' => ['nullable', 'date', 'before_or_equal:now'],
            'item' => ['required', 'array', 'min:1'],
            'item.*.kode_barang' => ['required', 'string', 'max:30'],
            'item.*.jumlah' => ['required', 'integer', 'min:1'],
            'metode_bayar' => ['required', Rule::enum(MetodeBayar::class)],
            'nominal_bayar' => ['required', 'integer', 'min:0'],
            'referensi_bayar' => ['nullable', 'string', 'max:100'],
        ]);

        $nomorDipakai = filled($validated['no_transaksi'] ?? null) && Transaksi::query()
            ->where('no_transaksi', $validated['no_transaksi'])
            ->where('kunci_idempoten', '!=', $validated['kunci_idempoten'])
            ->exists();

        if ($nomorDipakai) {
            return response()->json(['message' => "Nomor {$validated['no_transaksi']} sudah dipakai transaksi lain."], 422);
        }

        $shift = $kelolaShift->shiftTerbuka($request->user());

        if (! $shift) {
            return response()->json(['message' => 'Kasir ini belum membuka shift.'], 422);
        }

        ['transaksi' => $transaksi, 'baru' => $baru] = $simpanTransaksi->simpan(
            $shift,
            array_values($validated['item']),
            MetodeBayar::from($validated['metode_bayar']),
            (int) $validated['nominal_bayar'],
            $validated['kunci_idempoten'],
            $validated['referensi_bayar'] ?? null,
            isset($validated['waktu']) ? Carbon::parse($validated['waktu']) : null,
            noTransaksi: $validated['no_transaksi'] ?? null,
        );

        return response()->json([
            'no_transaksi' => $transaksi->no_transaksi,
            'total' => $transaksi->total,
            'kembalian' => $transaksi->kembalian,
            'sudah_ada' => ! $baru,
        ], $baru ? 201 : 200);
    }
}
