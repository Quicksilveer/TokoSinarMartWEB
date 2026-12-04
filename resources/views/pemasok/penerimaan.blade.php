<x-layouts.app :judul="'Barang masuk '.$penerimaan->no_faktur">
    <section class="kartu grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
        <div><p class="text-neutral-500">Tanggal</p><p class="font-medium">{{ $penerimaan->tanggal->format('d/m/Y') }}</p></div>
        <div><p class="text-neutral-500">Nomor PO</p><p class="font-medium">{{ $penerimaan->pesananPembelian?->no_po ?? '-' }}</p></div>
        <div><p class="text-neutral-500">Verifikasi pemilik</p><x-status-verifikasi :status="$penerimaan->status_verifikasi" /></div>
        <div><p class="text-neutral-500">Pembayaran</p>@include('pemasok._status-bayar')</div>
    </section>

    <section class="kartu overflow-x-auto p-0">
        <table class="tabel">
            <thead><tr><th>Barang</th><th class="text-right">Jumlah faktur</th><th class="text-right">Baik</th><th class="text-right">Rusak</th><th>Catatan kondisi</th></tr></thead>
            <tbody class="divide-y divide-neutral-100">
                @foreach ($penerimaan->detail as $detail)
                    <tr>
                        <td><span class="font-mono text-xs">{{ $detail->kode_barang }}</span> {{ $detail->barang->nama }}</td>
                        <td class="text-right tabular-nums">{{ $detail->jumlah_faktur }}</td>
                        <td class="text-right tabular-nums">{{ $detail->jumlah_baik }}</td>
                        <td class="text-right tabular-nums">{{ $detail->jumlah_rusak }}</td>
                        <td>{{ $detail->catatan ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>

    <a href="{{ route('pemasok.beranda') }}" class="tombol tombol-sekunder">Kembali</a>
</x-layouts.app>
