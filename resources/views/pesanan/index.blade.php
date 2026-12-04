<x-layouts.app judul="Pesanan ke pemasok">
    <x-slot:aksi>
        <a href="{{ route('pesanan.create') }}" class="tombol tombol-utama">Buat pesanan</a>
    </x-slot:aksi>

    <div class="kartu overflow-x-auto p-0">
        <table class="tabel">
            <thead><tr><th>No. PO</th><th>Tanggal</th><th>Pemasok</th><th class="text-right">Total item</th><th>Status</th><th>Dibuat oleh</th></tr></thead>
            <tbody class="divide-y divide-neutral-100">
                @forelse ($daftarPesanan as $pesanan)
                    <tr>
                        <td><a href="{{ route('pesanan.show', $pesanan) }}" class="font-medium underline">{{ $pesanan->no_po }}</a></td>
                        <td>{{ $pesanan->tanggal->format('d/m/Y') }}</td>
                        <td>{{ $pesanan->pemasok->nama }}</td>
                        <td class="text-right tabular-nums">{{ $pesanan->detail_sum_jumlah }}</td>
                        <td><x-lencana :nada="match ($pesanan->status) { \App\Enums\StatusPesanan::MenungguPenerimaan => 'peringatan', \App\Enums\StatusPesanan::Diterima => 'baik', default => 'netral' }">{{ $pesanan->status->label() }}</x-lencana></td>
                        <td>{{ $pesanan->pembuat->nama }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-neutral-500">Belum ada PO.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $daftarPesanan->links() }}
</x-layouts.app>
