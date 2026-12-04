<x-layouts.app :judul="'Transaksi '.$transaksi->no_transaksi">
    @if ($asli && $transaksi->status === \App\Enums\StatusTransaksi::Lunas)
        <div class="rounded-lg border border-neutral-200 bg-neutral-50 px-4 py-3 text-sm text-black" role="alert">
            <strong>Diduga dobel</strong> dari
            <a class="underline" href="{{ route('transaksi.show', $asli) }}">{{ $asli->no_transaksi }}</a>
            ({{ $asli->waktu->format('H:i:s') }}): kasir sama, rincian dan total sama, selisih waktu {{ (int) $asli->waktu->diffInSeconds($transaksi->waktu) }} detik.
            @unless ($transaksi->kunci_idempoten) Transaksi ini tidak memiliki kunci idempoten. @endunless
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="kartu lg:col-span-2">
            <div class="mb-4 grid gap-3 text-sm sm:grid-cols-3">
                <div><p class="text-neutral-500">Waktu</p><p class="font-medium">{{ $transaksi->waktu->format('d/m/Y H:i:s') }}</p></div>
                <div><p class="text-neutral-500">Kasir</p><p class="font-medium">{{ $transaksi->shift->kasir->nama }} · <a class="underline" href="{{ route('shift.show', $transaksi->shift) }}">shift #{{ $transaksi->shift_id }}</a></p></div>
                <div><p class="text-neutral-500">Status</p><p class="font-medium">{{ $transaksi->status->label() }} · <a class="underline" href="{{ route('kasir.transaksi.struk', $transaksi) }}">struk</a></p></div>
                @if ($transaksi->referensi_bayar)
                    <div><p class="text-neutral-500">Referensi bayar</p><p class="font-medium">{{ $transaksi->referensi_bayar }}</p></div>
                @endif
            </div>
            <table class="tabel">
                <thead><tr><th>Barang</th><th class="text-right">Jumlah</th><th class="text-right">Harga</th><th class="text-right">Subtotal</th></tr></thead>
                <tbody class="divide-y divide-neutral-100">
                    @foreach ($transaksi->detail as $detail)
                        <tr>
                            <td>{{ $detail->barang->nama }}</td>
                            <td class="text-right tabular-nums">{{ $detail->jumlah }}</td>
                            <td class="text-right tabular-nums">@rupiah($detail->harga_satuan)</td>
                            <td class="text-right tabular-nums">@rupiah($detail->subtotal())</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="text-sm">
                    <tr><td colspan="3" class="px-4 py-1 text-right">Subtotal</td><td class="px-4 py-1 text-right tabular-nums">@rupiah($transaksi->subtotal)</td></tr>
                    <tr><td colspan="3" class="px-4 py-1 text-right">Diskon</td><td class="px-4 py-1 text-right tabular-nums">@rupiah(-$transaksi->diskon)</td></tr>
                    <tr class="font-semibold"><td colspan="3" class="px-4 py-1 text-right">Total</td><td class="px-4 py-1 text-right tabular-nums">@rupiah($transaksi->total)</td></tr>
                    <tr><td colspan="3" class="px-4 py-1 text-right">{{ $transaksi->metode_bayar->label() }}</td><td class="px-4 py-1 text-right tabular-nums">@rupiah($transaksi->nominal_bayar)</td></tr>
                    <tr><td colspan="3" class="px-4 py-1 text-right">Kembali</td><td class="px-4 py-1 text-right tabular-nums">@rupiah($transaksi->kembalian)</td></tr>
                </tfoot>
            </table>
        </section>

        <section class="space-y-4">
            @if ($transaksi->status === \App\Enums\StatusTransaksi::Lunas)
                <form method="POST" action="{{ route('transaksi.tandai-duplikat', $transaksi) }}" class="kartu space-y-3">
                    @csrf
                    <h2 class="font-semibold text-neutral-900">Tandai sebagai dobel</h2>
                    <p class="text-sm text-neutral-600">Transaksinya tetap tersimpan. Yang berubah cuma statusnya, dan transaksi ini tidak lagi dihitung sebagai penjualan. Alasanmu dicatat di riwayat perubahan.</p>
                    <label for="alasan" class="label">Alasan (min. 10 karakter)</label>
                    <textarea id="alasan" name="alasan" rows="3" required minlength="10" class="isian">{{ old('alasan') }}</textarea>
                    <button class="tombol tombol-merah">Tandai dobel</button>
                </form>
            @endif

            <div class="kartu">
                <h2 class="mb-2 font-semibold text-neutral-900">Jejak perubahan</h2>
                @forelse ($jejak as $entri)
                    <p class="text-sm"><span class="text-neutral-500">{{ $entri->waktu->format('d/m/Y H:i') }} · {{ $entri->pengguna?->nama }}</span><br>{{ $entri->aksi }}: {{ $entri->alasan }}</p>
                @empty
                    <p class="text-sm text-neutral-500">Belum ada perubahan.</p>
                @endforelse
            </div>

            @if ($transaksi->retur->isNotEmpty())
                <div class="kartu">
                    <h2 class="mb-2 font-semibold text-neutral-900">Retur terkait</h2>
                    @foreach ($transaksi->retur as $retur)
                        <a class="block text-sm underline" href="{{ route('retur.show', $retur) }}">{{ $retur->no_retur }} ({{ $retur->status->label() }})</a>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</x-layouts.app>
