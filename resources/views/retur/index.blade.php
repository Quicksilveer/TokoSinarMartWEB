<x-layouts.app judul="Setujui retur">
    <nav class="flex flex-wrap gap-2 text-sm" aria-label="Filter status">
        @foreach (['' => 'Semua', 'menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak'] as $nilai => $label)
            <a href="{{ route('retur.index', array_filter(['status' => $nilai])) }}"
               @class(['rounded-full px-3 py-1 ring-1 ring-neutral-300', 'bg-neutral-900 text-white ring-neutral-900' => ($status ?? '') === $nilai, 'bg-white hover:bg-neutral-50' => ($status ?? '') !== $nilai])>{{ $label }}</a>
        @endforeach
    </nav>

    <div class="kartu overflow-x-auto p-0">
        <table class="tabel">
            <thead><tr><th>No. retur</th><th>Tanggal</th><th>No. transaksi</th><th>Barang</th><th class="text-right">Jumlah</th><th>Alasan</th><th class="text-right">Pengembalian</th><th>Status</th></tr></thead>
            <tbody class="divide-y divide-neutral-100">
                @forelse ($daftarRetur as $retur)
                    <tr>
                        <td><a class="font-medium underline" href="{{ route('retur.show', $retur) }}">{{ $retur->no_retur }}</a></td>
                        <td>{{ $retur->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
                        <td>{{ $retur->transaksi->no_transaksi }}</td>
                        <td>{{ $retur->barang->nama }}</td>
                        <td class="text-right tabular-nums">{{ $retur->jumlah }}</td>
                        <td>{{ $retur->alasan }}</td>
                        <td class="text-right tabular-nums">@rupiah($retur->nilai_pengembalian)</td>
                        <td><x-status-verifikasi :status="$retur->status" /></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-neutral-500">Belum ada retur.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $daftarRetur->links() }}
</x-layouts.app>
