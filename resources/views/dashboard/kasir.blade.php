<x-layouts.app judul="Beranda kasir">
    <section class="grid gap-4 sm:grid-cols-3">
        <x-stat label="Status shift" :nilai="$shiftTerbuka ? 'Shift '.$shiftTerbuka->nomorShift().' terbuka' : 'Belum dibuka'" :nada="$shiftTerbuka ? 'baik' : 'peringatan'" :tautan="route('kasir.shift')" />
        <a href="{{ route('kasir.transaksi.create') }}" class="kartu flex items-center justify-center font-semibold hover:bg-neutral-50">Transaksi penjualan →</a>
        <a href="{{ route('kasir.retur.create') }}" class="kartu flex items-center justify-center font-semibold hover:bg-neutral-50">Ajukan retur →</a>
    </section>
    <p class="text-sm text-neutral-500">Kasir bisa jualan, mengurus retur, dan buka-tutup shift. Data barang dan laporan hanya untuk gudang dan pemilik.</p>

    <section class="kartu overflow-x-auto p-0">
        <h2 class="px-5 pt-5 font-semibold text-neutral-900">Riwayat shift saya</h2>
        <table class="tabel mt-3">
            <thead><tr><th>Buka</th><th>Tutup</th><th class="text-right">Modal awal</th><th class="text-right">Uang fisik</th><th class="text-right">Selisih</th><th>Status</th></tr></thead>
            <tbody class="divide-y divide-neutral-100">
                @forelse ($daftarShift as $shift)
                    <tr>
                        <td>{{ $shift->waktu_buka->format('d/m/Y H:i') }}</td>
                        <td>{{ $shift->waktu_tutup?->format('d/m/Y H:i') ?? '-' }}</td>
                        <td class="text-right tabular-nums">@rupiah($shift->modal_awal)</td>
                        <td class="text-right tabular-nums">{{ $shift->uang_fisik === null ? '-' : 'Rp'.number_format($shift->uang_fisik, 0, ',', '.') }}</td>
                        <td class="text-right tabular-nums">{{ $shift->selisih === null ? '-' : 'Rp'.number_format($shift->selisih, 0, ',', '.') }}</td>
                        <td>@if ($shift->terkunci)<x-lencana>Terkunci</x-lencana>@else<x-lencana nada="info">Terbuka</x-lencana>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-neutral-500">Belum ada shift.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
</x-layouts.app>
