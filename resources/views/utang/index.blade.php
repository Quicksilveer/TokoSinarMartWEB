<x-layouts.app judul="Utang ke pemasok">
    @forelse ($perPemasok as $namaPemasok => $daftarUtang)
        @php $sisa = $daftarUtang->whereNull('dibayar_pada')->sum(fn ($p) => $p->detail->sum(fn ($d) => $d->jumlah_baik * $d->hargaBeli())); @endphp
        <section class="kartu overflow-x-auto p-0">
            <div class="flex items-center justify-between px-5 pt-5">
                <h2 class="font-semibold text-neutral-900">{{ $namaPemasok }}</h2>
                <span class="text-sm">Sisa utang: <strong>@rupiah($sisa)</strong></span>
            </div>
            <table class="tabel mt-3">
                <thead><tr><th>No. faktur</th><th>Tanggal</th><th>Jatuh tempo</th><th class="text-right">Nilai utang (barang baik)</th><th class="text-right">Klaim barang rusak</th><th>Status</th><th></th></tr></thead>
                <tbody class="divide-y divide-neutral-100">
                    @foreach ($daftarUtang as $penerimaan)
                        @php
                            $nilai = $penerimaan->detail->sum(fn ($d) => $d->jumlah_baik * $d->hargaBeli());
                            $klaim = $penerimaan->detail->sum(fn ($d) => $d->jumlah_rusak * $d->hargaBeli());
                            $lewat = ! $penerimaan->dibayar_pada && $penerimaan->jatuh_tempo?->isPast();
                        @endphp
                        <tr>
                            <td><a class="underline" href="{{ route('penerimaan.show', $penerimaan) }}">{{ $penerimaan->no_faktur }}</a></td>
                            <td>{{ $penerimaan->tanggal->format('d/m/Y') }}</td>
                            <td>{{ $penerimaan->jatuh_tempo?->format('d/m/Y') ?? '-' }} @if ($lewat)<x-lencana nada="bahaya">lewat jatuh tempo</x-lencana>@endif</td>
                            <td class="text-right tabular-nums">@rupiah($nilai)</td>
                            <td class="text-right tabular-nums">@rupiah($klaim)</td>
                            <td>@if ($penerimaan->dibayar_pada)<x-lencana nada="baik">Lunas {{ $penerimaan->dibayar_pada->format('d/m/Y') }}</x-lencana>@else<x-lencana nada="peringatan">Belum dibayar</x-lencana>@endif</td>
                            <td class="text-right">
                                @unless ($penerimaan->dibayar_pada)
                                    <form method="POST" action="{{ route('utang.lunasi', $penerimaan) }}">@csrf<button class="tombol tombol-sekunder px-3 py-1">Catat pelunasan</button></form>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @empty
        <p class="kartu text-sm text-neutral-500">Tidak ada utang ke pemasok.</p>
    @endforelse
</x-layouts.app>
