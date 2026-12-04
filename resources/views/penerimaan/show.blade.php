<x-layouts.app :judul="'Barang masuk '.$penerimaan->no_faktur">
    <section class="kartu grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
        <div><p class="text-neutral-500">Pemasok</p><p class="font-medium">{{ $penerimaan->pemasok->nama }}</p></div>
        <div><p class="text-neutral-500">Tanggal</p><p class="font-medium">{{ $penerimaan->tanggal->translatedFormat('d F Y') }}</p></div>
        <div><p class="text-neutral-500">Pembayaran</p><p class="font-medium">{{ $penerimaan->status_bayar->label() }}{{ $penerimaan->jatuh_tempo ? ' · jatuh tempo '.$penerimaan->jatuh_tempo->format('d/m/Y') : '' }}</p></div>
        <div><p class="text-neutral-500">Status</p><x-status-verifikasi :status="$penerimaan->status_verifikasi" /></div>
        <div><p class="text-neutral-500">Nomor PO</p><p class="font-medium">@if ($penerimaan->pesananPembelian)<a class="underline" href="{{ route('pesanan.show', $penerimaan->pesananPembelian) }}">{{ $penerimaan->pesananPembelian->no_po }}</a>@else, @endif</p></div>
        <div><p class="text-neutral-500">Dicatat oleh</p><p class="font-medium">{{ $penerimaan->pembuat->nama }}</p></div>
        @if ($penerimaan->verifikator)
            <div><p class="text-neutral-500">Diverifikasi oleh</p><p class="font-medium">{{ $penerimaan->verifikator->nama }}{{ $penerimaan->diverifikasi_pada ? ' · '.$penerimaan->diverifikasi_pada->format('d/m/Y H:i') : '' }}</p></div>
            <div class="sm:col-span-2"><p class="text-neutral-500">Catatan verifikasi</p><p class="font-medium">{{ $penerimaan->catatan_verifikasi ?? '-' }}</p></div>
        @endif
    </section>

    <section class="kartu overflow-x-auto p-0">
        <table class="tabel">
            <thead><tr><th>Barang</th><th class="text-right">Faktur</th><th class="text-right">Bagus</th><th class="text-right">Rusak</th><th>Catatan</th><th class="text-right">Stok sekarang</th><th class="text-right">Stok setelah disetujui</th><th class="text-right">Nilai kerugian</th></tr></thead>
            <tbody class="divide-y divide-neutral-100">
                @foreach ($penerimaan->detail as $detail)
                    <tr>
                        <td><span class="font-mono text-xs">{{ $detail->kode_barang }}</span> {{ $detail->barang->nama }}</td>
                        <td class="text-right tabular-nums">{{ $detail->jumlah_faktur }}</td>
                        <td class="text-right tabular-nums text-black">{{ $detail->jumlah_baik }}</td>
                        <td class="text-right tabular-nums text-black">{{ $detail->jumlah_rusak }}</td>
                        <td>{{ $detail->catatan ?? '-' }}</td>
                        <td class="text-right tabular-nums">{{ $detail->barang->stok }}</td>
                        <td class="text-right tabular-nums">{{ $penerimaan->isMenunggu() ? $detail->barang->stok + $detail->jumlah_baik : '-' }}</td>
                        <td class="text-right tabular-nums">@rupiah($detail->jumlah_rusak * $detail->hargaBeli())</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>

    @if ($penerimaan->isMenunggu())
        @if (auth()->user()->isPemilik())
            <section class="grid gap-4 lg:grid-cols-2">
                <form method="POST" action="{{ route('penerimaan.setujui', $penerimaan) }}" class="kartu space-y-3">
                    @csrf
                    <h2 class="font-semibold text-neutral-900">Terima barang</h2>
                    <p class="text-sm text-neutral-600">Yang masuk stok hanya barang yang bagus. Barang rusak dicatat di daftar barang rusak sesuai keputusanmu, dan PO-nya ditandai sudah diterima.</p>
                    @if ($penerimaan->detail->contains(fn ($d) => $d->jumlah_rusak > 0 || $d->jumlah_baik < $d->jumlah_faktur))
                        <fieldset class="space-y-2 text-sm">
                            <legend class="label">Barang yang rusak atau kurang mau diapakan?</legend>
                            @foreach (\App\Services\VerifikasiPenerimaan::KEPUTUSAN_SELISIH as $nilai => $label)
                                <label class="flex items-center gap-2"><input type="radio" name="keputusan" value="{{ $nilai }}" @checked($loop->first) required> {{ $label }}</label>
                            @endforeach
                        </fieldset>
                    @endif
                    <label for="catatan" class="label">Catatan (opsional)</label>
                    <input id="catatan" name="catatan" class="isian" placeholder="mis. 2 botol penyok diklaim ke pemasok">
                    <button class="tombol tombol-hijau">Setujui</button>
                </form>
                <form method="POST" action="{{ route('penerimaan.tolak', $penerimaan) }}" class="kartu space-y-3">
                    @csrf
                    <h2 class="font-semibold text-neutral-900">Tolak semua</h2>
                    <p class="text-sm text-neutral-600">Stok tidak berubah.</p>
                    <label for="alasan" class="label">Alasan penolakan</label>
                    <input id="alasan" name="alasan" required class="isian">
                    <button class="tombol tombol-merah">Tolak</button>
                </form>
            </section>
        @else
            <p class="rounded-lg border border-neutral-200 bg-neutral-50 px-4 py-3 text-sm text-black">Masih menunggu dicek pemilik, jadi stoknya belum ditambah.</p>
        @endif
    @endif
</x-layouts.app>
