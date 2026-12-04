<x-layouts.app judul="Riwayat jualan">
    <x-slot:aksi>
        <a href="{{ route('kasir.transaksi.create') }}" class="tombol tombol-utama">Transaksi baru</a>
    </x-slot:aksi>

    <div class="kartu overflow-x-auto p-0">
        <table class="tabel">
            <thead><tr><th>No. transaksi</th><th>Waktu</th><th class="text-right">Total</th><th>Metode</th><th>Status</th><th><span class="sr-only">Struk</span></th></tr></thead>
            <tbody class="divide-y divide-neutral-100">
                @forelse ($daftarTransaksi as $transaksi)
                    <tr>
                        <td class="font-medium">{{ $transaksi->no_transaksi }}</td>
                        <td>{{ $transaksi->waktu->format('d/m/Y H:i') }}</td>
                        <td class="text-right tabular-nums">@rupiah($transaksi->total)</td>
                        <td>{{ $transaksi->metode_bayar->label() }}</td>
                        <td><x-lencana :nada="$transaksi->status === \App\Enums\StatusTransaksi::Lunas ? 'baik' : 'netral'">{{ $transaksi->status->label() }}</x-lencana></td>
                        <td class="text-right"><a href="{{ route('kasir.transaksi.struk', $transaksi) }}" class="tombol tombol-sekunder px-3 py-1">Cetak ulang struk</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-neutral-500">Belum ada transaksi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="text-xs text-neutral-500">Transaksi yang sudah lunas tidak bisa diubah. Kalau ada yang salah, lewat retur.</p>
    {{ $daftarTransaksi->links() }}
</x-layouts.app>
