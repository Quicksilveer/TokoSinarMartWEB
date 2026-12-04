<x-layouts.app judul="Tutup shift">
    <div class="kartu overflow-x-auto p-0">
        <table class="tabel">
            <thead><tr><th>Kasir</th><th>Buka</th><th>Tutup</th><th class="text-right">Transaksi</th><th class="text-right">Modal awal</th><th class="text-right">Uang fisik</th><th class="text-right">Selisih tercatat</th><th>Status</th></tr></thead>
            <tbody class="divide-y divide-neutral-100">
                @forelse ($daftarShift as $shift)
                    <tr>
                        <td><a class="font-medium underline" href="{{ route('shift.show', $shift) }}">{{ $shift->kasir->nama }}</a></td>
                        <td>{{ $shift->waktu_buka->format('d/m/Y H:i') }}</td>
                        <td>{{ $shift->waktu_tutup?->format('d/m/Y H:i') ?? '-' }}</td>
                        <td class="text-right tabular-nums">{{ $shift->transaksi_count }}</td>
                        <td class="text-right tabular-nums">@rupiah($shift->modal_awal)</td>
                        <td class="text-right tabular-nums">{{ $shift->uang_fisik === null ? '-' : 'Rp'.number_format($shift->uang_fisik, 0, ',', '.') }}</td>
                        <td class="text-right tabular-nums">
                            @if ($shift->selisih === null)
                                -
                            @else
                                <span @class(['font-semibold text-black' => $shift->selisih !== 0])>@rupiah($shift->selisih)</span>
                            @endif
                        </td>
                        <td>@if ($shift->terkunci)<x-lencana>Terkunci</x-lencana>@else<x-lencana nada="info">Terbuka</x-lencana>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-neutral-500">Belum ada shift.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $daftarShift->links() }}
</x-layouts.app>
