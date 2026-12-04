<x-layouts.app judul="Cek transaksi">
    <form method="GET" class="flex flex-wrap items-end gap-3">
        <div>
            <label for="tanggal" class="label">Tanggal</label>
            <input id="tanggal" type="date" name="tanggal" value="{{ $tanggal?->toDateString() }}" class="isian">
        </div>
        <label class="flex items-center gap-2 pb-2 text-sm">
            <input type="checkbox" name="hanya_duplikat" value="1" class="rounded border-neutral-300" @checked(request()->boolean('hanya_duplikat'))> Hanya diduga dobel
        </label>
        <button class="tombol tombol-sekunder">Terapkan</button>
    </form>

    <p class="text-sm text-neutral-500">
        Transaksi ditandai <strong>diduga dobel</strong> kalau kasirnya sama, isi dan totalnya sama, dan jaraknya paling lama {{ \App\Services\DeteksiDuplikat::JENDELA_MENIT }} menit.
        Transaksi yang sudah lunas tidak bisa diubah atau dihapus.
    </p>

    <div class="kartu overflow-x-auto p-0">
        <table class="tabel">
            <thead><tr><th>No. transaksi</th><th>Waktu</th><th>Kasir</th><th>Rincian</th><th class="text-right">Total</th><th>Metode</th><th>Kunci idempoten</th><th>Status</th></tr></thead>
            <tbody class="divide-y divide-neutral-100">
                @forelse ($daftarTransaksi as $transaksi)
                    <tr @class(['bg-neutral-50' => $tersangka->has($transaksi->id)])>
                        <td><a class="font-medium underline" href="{{ route('transaksi.show', $transaksi) }}">{{ $transaksi->no_transaksi }}</a></td>
                        <td class="whitespace-nowrap">{{ $transaksi->waktu->format('d/m/Y H:i:s') }}</td>
                        <td>{{ $transaksi->shift->kasir->nama }}</td>
                        <td class="text-xs text-neutral-600">
                            @foreach ($transaksi->detail as $detail)
                                {{ $detail->barang->nama }} {{ $detail->jumlah }}×@if (! $loop->last), @endif
                            @endforeach
                        </td>
                        <td class="text-right tabular-nums">@rupiah($transaksi->total)</td>
                        <td>{{ $transaksi->metode_bayar->label() }}</td>
                        <td>@if ($transaksi->kunci_idempoten)<x-lencana nada="baik">ada</x-lencana>@else<x-lencana nada="peringatan">tidak ada</x-lencana>@endif</td>
                        <td class="space-y-1">
                            @if ($transaksi->status === \App\Enums\StatusTransaksi::Duplikat)
                                <x-lencana>{{ $transaksi->status->label() }}</x-lencana>
                            @else
                                <x-lencana nada="baik">{{ $transaksi->status->label() }}</x-lencana>
                            @endif
                            @if ($tersangka->has($transaksi->id))
                                <x-lencana nada="bahaya">Diduga dobel dari {{ $tersangka->get($transaksi->id)->no_transaksi }}</x-lencana>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-neutral-500">Tidak ada transaksi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.app>
