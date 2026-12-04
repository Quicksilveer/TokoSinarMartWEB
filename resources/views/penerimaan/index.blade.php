<x-layouts.app judul="Barang masuk">
    <x-slot:aksi>
        <a href="{{ route('penerimaan.create') }}" class="tombol tombol-utama">Catat barang masuk</a>
    </x-slot:aksi>

    <nav class="flex flex-wrap gap-2 text-sm" aria-label="Filter status">
        @foreach (['' => 'Semua', 'menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak'] as $nilai => $label)
            <a href="{{ route('penerimaan.index', array_filter(['status' => $nilai])) }}"
               @class(['rounded-full px-3 py-1 ring-1 ring-neutral-300', 'bg-neutral-900 text-white ring-neutral-900' => ($status ?? '') === $nilai, 'bg-white hover:bg-neutral-50' => ($status ?? '') !== $nilai])>{{ $label }}</a>
        @endforeach
    </nav>

    <div class="kartu overflow-x-auto p-0">
        <table class="tabel">
            <thead>
                <tr><th>Tanggal</th><th>No. faktur</th><th>Pemasok</th><th class="text-right">Faktur</th><th class="text-right">Baik</th><th class="text-right">Rusak</th><th>Bayar</th><th>Status</th><th>Dicatat oleh</th></tr>
            </thead>
            <tbody class="divide-y divide-neutral-100">
                @forelse ($daftarPenerimaan as $penerimaan)
                    <tr>
                        <td>{{ $penerimaan->tanggal->format('d/m/Y') }}</td>
                        <td><a href="{{ route('penerimaan.show', $penerimaan) }}" class="font-medium underline">{{ $penerimaan->no_faktur }}</a></td>
                        <td>{{ $penerimaan->pemasok->nama }}</td>
                        <td class="text-right tabular-nums">{{ $penerimaan->detail_sum_jumlah_faktur }}</td>
                        <td class="text-right tabular-nums">{{ $penerimaan->detail_sum_jumlah_baik }}</td>
                        <td class="text-right tabular-nums">{{ $penerimaan->detail_sum_jumlah_rusak }}</td>
                        <td>{{ $penerimaan->status_bayar->label() }}@if ($penerimaan->jatuh_tempo)<br><span class="text-xs text-neutral-500">JT {{ $penerimaan->jatuh_tempo->format('d/m/Y') }}</span>@endif</td>
                        <td><x-status-verifikasi :status="$penerimaan->status_verifikasi" /></td>
                        <td>{{ $penerimaan->pembuat->nama }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-neutral-500">Belum ada penerimaan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $daftarPenerimaan->links() }}
</x-layouts.app>
