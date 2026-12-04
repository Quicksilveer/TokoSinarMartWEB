<x-layouts.app :judul="'Halaman pemasok: '.$pemasok->nama">
    <p class="text-sm text-neutral-600">Anda hanya melihat pesanan, barang masuk, dan pembayaran yang ditujukan ke <strong>{{ $pemasok->nama }}</strong>.</p>

    <section class="kartu overflow-x-auto p-0">
        <h2 class="px-5 pt-5 font-semibold">Pesanan restok untuk Anda</h2>
        <table class="tabel mt-3">
            <thead><tr><th>No. PO</th><th>Tanggal</th><th class="text-right">Jenis barang</th><th>Status</th></tr></thead>
            <tbody class="divide-y divide-neutral-100">
                @forelse ($daftarPesanan as $pesanan)
                    <tr>
                        <td><a class="underline" href="{{ route('pemasok.pesanan', $pesanan) }}">{{ $pesanan->no_po }}</a></td>
                        <td>{{ $pesanan->tanggal->format('d/m/Y') }}</td>
                        <td class="text-right tabular-nums">{{ $pesanan->detail_count }}</td>
                        <td>{{ $pesanan->status->label() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-neutral-500">Belum ada pesanan restok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <section class="kartu overflow-x-auto p-0">
        <h2 class="px-5 pt-5 font-semibold">Status penerimaan barang</h2>
        <table class="tabel mt-3">
            <thead><tr><th>No. faktur</th><th>Tanggal</th><th class="text-right">Faktur</th><th class="text-right">Baik</th><th class="text-right">Rusak</th><th>Verifikasi</th><th>Pembayaran</th></tr></thead>
            <tbody class="divide-y divide-neutral-100">
                @forelse ($daftarPenerimaan as $penerimaan)
                    <tr>
                        <td><a class="underline" href="{{ route('pemasok.penerimaan', $penerimaan) }}">{{ $penerimaan->no_faktur }}</a></td>
                        <td>{{ $penerimaan->tanggal->format('d/m/Y') }}</td>
                        <td class="text-right tabular-nums">{{ $penerimaan->detail->sum('jumlah_faktur') }}</td>
                        <td class="text-right tabular-nums">{{ $penerimaan->detail->sum('jumlah_baik') }}</td>
                        <td class="text-right tabular-nums">{{ $penerimaan->detail->sum('jumlah_rusak') }}</td>
                        <td><x-status-verifikasi :status="$penerimaan->status_verifikasi" /></td>
                        <td>@include('pemasok._status-bayar')</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-neutral-500">Belum ada barang masuk.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <section class="kartu overflow-x-auto p-0">
        <h2 class="px-5 pt-5 font-semibold">Utang toko kepada Anda</h2>
        <table class="tabel mt-3">
            <thead><tr><th>No. faktur</th><th class="text-right">Nilai faktur</th><th>Jatuh tempo</th><th>Status</th></tr></thead>
            <tbody class="divide-y divide-neutral-100">
                @forelse ($daftarUtang as $penerimaan)
                    <tr>
                        <td>{{ $penerimaan->no_faktur }}</td>
                        <td class="text-right tabular-nums">@rupiah($penerimaan->detail->sum(fn ($d) => $d->jumlah_faktur * $d->hargaBeli()))</td>
                        <td>{{ $penerimaan->jatuh_tempo?->format('d/m/Y') ?? '-' }}</td>
                        <td>@include('pemasok._status-bayar')</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-neutral-500">Tidak ada pembelian dengan utang.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
</x-layouts.app>
