<x-layouts.app judul="Barang rusak">
    <section class="kartu overflow-x-auto p-0">
        <h2 class="px-5 pt-5 font-semibold text-neutral-900">Rusak saat barang datang</h2>
        <table class="tabel mt-3">
            <thead><tr><th>Tanggal</th><th>Barang</th><th class="text-right">Jumlah</th><th class="text-right">Nilai</th><th>Keterangan</th></tr></thead>
            <tbody class="divide-y divide-neutral-100">
                @forelse ($returPemasok as $kerugian)
                    <tr><td>{{ $kerugian->tanggal->format('d/m/Y') }}</td><td>{{ $kerugian->barang->nama }}</td><td class="text-right tabular-nums">{{ $kerugian->jumlah }}</td><td class="text-right tabular-nums">@rupiah($kerugian->nilai)</td><td>{{ $kerugian->keterangan }}</td></tr>
                @empty
                    <tr><td colspan="5" class="text-center text-neutral-500">Belum ada.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <section class="kartu overflow-x-auto p-0">
        <h2 class="px-5 pt-5 font-semibold text-neutral-900">Rusak dari retur pembeli</h2>
        <table class="tabel mt-3">
            <thead><tr><th>Tanggal</th><th>Barang</th><th class="text-right">Jumlah</th><th class="text-right">Nilai (harga beli)</th><th>Keterangan</th></tr></thead>
            <tbody class="divide-y divide-neutral-100">
                @forelse ($kerugianRetur as $kerugian)
                    <tr><td>{{ $kerugian->tanggal->format('d/m/Y') }}</td><td>{{ $kerugian->barang->nama }}</td><td class="text-right tabular-nums">{{ $kerugian->jumlah }}</td><td class="text-right tabular-nums">@rupiah($kerugian->nilai)</td><td>{{ $kerugian->keterangan }}</td></tr>
                @empty
                    <tr><td colspan="5" class="text-center text-neutral-500">Belum ada.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
</x-layouts.app>
