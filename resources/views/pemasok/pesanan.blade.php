<x-layouts.app :judul="'Pesanan '.$pesanan->no_po">
    <section class="kartu grid gap-4 text-sm sm:grid-cols-3">
        <div><p class="text-neutral-500">Tanggal</p><p class="font-medium">{{ $pesanan->tanggal->format('d/m/Y') }}</p></div>
        <div><p class="text-neutral-500">Status</p><p class="font-medium">{{ $pesanan->status->label() }}</p></div>
        <div><p class="text-neutral-500">Catatan</p><p class="font-medium">{{ $pesanan->catatan ?? '-' }}</p></div>
    </section>

    <section class="kartu overflow-x-auto p-0">
        <table class="tabel">
            <thead><tr><th>Barang</th><th class="text-right">Jumlah dipesan</th></tr></thead>
            <tbody class="divide-y divide-neutral-100">
                @foreach ($pesanan->detail as $detail)
                    <tr><td><span class="font-mono text-xs">{{ $detail->kode_barang }}</span> {{ $detail->barang->nama }}</td><td class="text-right tabular-nums">{{ $detail->jumlah }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </section>

    <a href="{{ route('pemasok.beranda') }}" class="tombol tombol-sekunder">Kembali</a>
</x-layouts.app>
