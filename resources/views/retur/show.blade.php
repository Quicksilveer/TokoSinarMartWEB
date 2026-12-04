<x-layouts.app :judul="'Retur '.$retur->no_retur">
    <div class="grid gap-6 lg:grid-cols-3">
        <section class="kartu space-y-4 lg:col-span-2">
            <dl class="grid gap-3 text-sm sm:grid-cols-3">
                <div><dt class="text-neutral-500">No. transaksi</dt><dd class="font-medium"><a class="underline" href="{{ route('transaksi.show', $retur->transaksi) }}">{{ $retur->transaksi->no_transaksi }}</a></dd></div>
                <div><dt class="text-neutral-500">Tanggal beli</dt><dd class="font-medium">{{ $retur->transaksi->waktu->format('d/m/Y H:i') }}</dd></div>
                <div><dt class="text-neutral-500">Tanggal retur</dt><dd class="font-medium">{{ $retur->created_at?->format($retur->created_at->format('H:i') === '00:00' ? 'd/m/Y' : 'd/m/Y H:i') ?? 'Tidak tercatat' }}</dd></div>
                <div><dt class="text-neutral-500">Barang</dt><dd class="font-medium">{{ $retur->barang->nama }} × {{ $retur->jumlah }}</dd></div>
                <div><dt class="text-neutral-500">Alasan</dt><dd class="font-medium">{{ $retur->alasan }}</dd></div>
                <div><dt class="text-neutral-500">Tindakan</dt><dd class="font-medium">{{ $retur->tindakan === 'uang_kembali' ? 'Pengembalian uang' : 'Tukar barang' }}</dd></div>
                <div><dt class="text-neutral-500">Nilai pengembalian</dt><dd class="font-medium">@rupiah($retur->nilai_pengembalian)</dd></div>
                <div><dt class="text-neutral-500">Kondisi menurut kasir</dt><dd class="font-medium">{{ $retur->layak_jual ? 'Layak jual' : 'Tidak layak jual' }}</dd></div>
                <div><dt class="text-neutral-500">Status</dt><dd><x-status-verifikasi :status="$retur->status" /></dd></div>
            </dl>

            @if ($retur->masihDalamBatasWaktu())
                <x-lencana nada="baik">Masih dalam batas {{ \App\Models\Retur::BATAS_HARI }} hari</x-lencana>
            @else
                <x-lencana nada="bahaya">Melewati batas {{ \App\Models\Retur::BATAS_HARI }} hari</x-lencana>
            @endif

            <p class="text-xs text-neutral-500">Uang kembali dihitung dari harga barang setelah diskon belanja. Contoh: Rp5.000 dengan diskon 5% jadi Rp4.750.</p>

            @if ($returSeStruk->count() > 1)
                <div class="space-y-2">
                    <h2 class="font-semibold text-neutral-900">Semua barang retur dari struk ini ({{ $returSeStruk->count() }})</h2>
                    <div class="overflow-x-auto">
                        <table class="tabel">
                            <thead><tr><th>No. retur</th><th>Barang</th><th class="text-right">Jumlah</th><th>Kondisi</th><th class="text-right">Pengembalian</th><th>Status</th></tr></thead>
                            <tbody class="divide-y divide-neutral-100">
                                @foreach ($returSeStruk as $item)
                                    <tr @class(['bg-neutral-50' => $item->is($retur)])>
                                        <td><a class="underline" href="{{ route('retur.show', $item) }}">{{ $item->no_retur }}</a></td>
                                        <td>{{ $item->barang->nama }}</td>
                                        <td class="text-right tabular-nums">{{ $item->jumlah }}</td>
                                        <td>{{ $item->layak_jual ? 'Layak jual' : 'Rusak' }}</td>
                                        <td class="text-right tabular-nums">@rupiah($item->nilai_pengembalian)</td>
                                        <td><x-status-verifikasi :status="$item->status" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            @if ($retur->penyetuju)
                <p class="text-sm">Diproses oleh <strong>{{ $retur->penyetuju->nama }}</strong> {{ $retur->disetujui_pada ? 'pada '.$retur->disetujui_pada->format('d/m/Y H:i') : '' }}.</p>
            @endif
        </section>

        @if ($retur->isMenunggu())
            <section class="space-y-4">
                @if ($returSeStruk->filter->isMenunggu()->count() > 1)
                    <form method="POST" action="{{ route('retur.setujui-semua', $retur) }}" class="kartu space-y-3">
                        @csrf
                        <h2 class="font-semibold text-neutral-900">Setujui semua ({{ $returSeStruk->filter->isMenunggu()->count() }} barang)</h2>
                        <p class="text-sm text-neutral-600">Semua barang retur dari struk ini disetujui sekaligus sesuai kondisi yang dicatat kasir.</p>
                        <label for="catatan_semua" class="label">Catatan (opsional)</label>
                        <input id="catatan_semua" name="catatan" class="isian">
                        <button class="tombol tombol-hijau">Setujui semua</button>
                    </form>
                @endif
                <form method="POST" action="{{ route('retur.setujui', $retur) }}" class="kartu space-y-3">
                    @csrf
                    <h2 class="font-semibold text-neutral-900">Setujui retur</h2>
                    <fieldset class="space-y-2 text-sm">
                        <legend class="label">Kondisi barang</legend>
                        <label class="flex items-start gap-2"><input type="radio" name="layak_jual" value="1" @checked($retur->layak_jual) required> Masih bisa dijual, masuk lagi ke stok</label>
                        <label class="flex items-start gap-2"><input type="radio" name="layak_jual" value="0" @checked(! $retur->layak_jual)> Rusak, dicatat sebagai barang rusak (stok tidak bertambah)</label>
                    </fieldset>
                    <label for="catatan" class="label">Catatan (opsional)</label>
                    <input id="catatan" name="catatan" class="isian">
                    <button class="tombol tombol-hijau">Setujui</button>
                </form>
                <form method="POST" action="{{ route('retur.tolak', $retur) }}" class="kartu space-y-3">
                    @csrf
                    <h2 class="font-semibold text-neutral-900">Tolak retur</h2>
                    <label for="alasan" class="label">Alasan</label>
                    <input id="alasan" name="alasan" required class="isian">
                    <button class="tombol tombol-merah">Tolak</button>
                </form>
            </section>
        @endif
    </div>
</x-layouts.app>
