<x-layouts.app judul="Laporan">
    <x-slot:aksi>
        <button type="button" onclick="window.print()" class="tombol tombol-sekunder">Cetak</button>
        <a href="{{ route('laporan.ekspor', ['periode' => $periode, 'tanggal' => $tanggal->toDateString()]) }}" class="tombol tombol-utama">Ekspor CSV</a>
    </x-slot:aksi>

    <form method="GET" class="flex flex-wrap items-end gap-3 print:hidden">
        <div>
            <label for="periode" class="label">Periode</label>
            <select id="periode" name="periode" class="isian">
                @foreach (['harian' => 'Harian', 'mingguan' => 'Mingguan', 'bulanan' => 'Bulanan'] as $nilai => $label)
                    <option value="{{ $nilai }}" @selected($periode === $nilai)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="tanggal" class="label">Tanggal acuan</label>
            <input id="tanggal" type="date" name="tanggal" value="{{ $tanggal->toDateString() }}" class="isian">
        </div>
        <button class="tombol tombol-sekunder">Tampilkan</button>
    </form>

    <p class="text-sm text-neutral-500">{{ $mulai->translatedFormat('d F Y') }} - {{ $selesai->translatedFormat('d F Y') }} · transaksi dobel tidak ikut dihitung.</p>

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Penjualan" :nilai="'Rp'.number_format($ringkasan['penjualan'], 0, ',', '.')" :keterangan="$ringkasan['jumlah_transaksi'].' transaksi · diskon Rp'.number_format($ringkasan['diskon'], 0, ',', '.')" nada="baik" />
        <x-stat label="Laba kotor" :nilai="'Rp'.number_format($ringkasan['laba_kotor'], 0, ',', '.')" :keterangan="'HPP Rp'.number_format($ringkasan['hpp'], 0, ',', '.')" />
        <x-stat label="Pengembalian retur" :nilai="'Rp'.number_format($ringkasan['pengembalian_retur'], 0, ',', '.')" />
        <x-stat label="Kerugian barang rusak" :nilai="'Rp'.number_format($ringkasan['kerugian'], 0, ',', '.')" :nada="$ringkasan['kerugian'] ? 'peringatan' : 'netral'" />
    </section>

    <div class="grid gap-6 xl:grid-cols-2">
        <section class="kartu overflow-x-auto">
            <h2 class="mb-3 font-semibold text-neutral-900">Penjualan per hari</h2>
            <table class="tabel">
                <thead><tr><th>Tanggal</th><th class="text-right">Transaksi</th><th class="text-right">Total</th></tr></thead>
                <tbody class="divide-y divide-neutral-100">
                    @forelse ($ringkasan['per_hari'] as $hari)
                        <tr><td>{{ \Illuminate\Support\Carbon::parse($hari->tanggal)->format('d/m/Y') }}</td><td class="text-right tabular-nums">{{ $hari->jumlah }}</td><td class="text-right tabular-nums">@rupiah($hari->total)</td></tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-neutral-500">Tidak ada penjualan.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <h3 class="mt-4 mb-2 text-sm font-semibold text-neutral-700">Per metode bayar</h3>
            <ul class="text-sm">
                @foreach (\App\Enums\MetodeBayar::cases() as $metode)
                    <li class="flex justify-between py-1"><span>{{ $metode->label() }}</span><span class="tabular-nums">@rupiah($ringkasan['per_metode'][$metode->value] ?? 0)</span></li>
                @endforeach
            </ul>
        </section>

        <section class="kartu overflow-x-auto">
            <h2 class="mb-3 font-semibold text-neutral-900">Barang paling laku</h2>
            @if ($ringkasan['terlaris']->isEmpty())
                <p class="text-sm text-neutral-500">Tidak ada penjualan.</p>
            @else
                @php $maks = max(1, (int) $ringkasan['terlaris']->max('terjual')); @endphp
                <ol class="space-y-3" aria-label="Grafik batang produk terlaris">
                    @foreach ($ringkasan['terlaris'] as $barang)
                        <li class="grid grid-cols-[8rem_1fr_3rem] items-center gap-3 text-sm">
                            <span class="truncate">{{ $barang->nama }}</span>
                            <span class="h-5 rounded bg-neutral-100"><span class="block h-5 rounded bg-black print:bg-neutral-700" style="width: {{ round($barang->terjual / $maks * 100) }}%"></span></span>
                            <span class="text-right tabular-nums">{{ $barang->terjual }}</span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>

        <section class="kartu overflow-x-auto xl:col-span-2">
            <h2 class="mb-3 font-semibold text-neutral-900">Untung per barang <span class="text-sm font-normal text-neutral-500">(harga jual dikurangi harga beli, dikali jumlah terjual)</span></h2>
            <table class="tabel">
                <thead><tr><th>Kode</th><th>Barang</th><th class="text-right">Terjual</th><th class="text-right">Penjualan</th><th class="text-right">HPP</th><th class="text-right">Laba kotor</th><th class="text-right">Margin</th></tr></thead>
                <tbody class="divide-y divide-neutral-100">
                    @forelse ($ringkasan['laba_per_barang'] as $barang)
                        <tr>
                            <td class="font-mono text-xs">{{ $barang->kode }}</td>
                            <td>{{ $barang->nama }}</td>
                            <td class="text-right tabular-nums">{{ $barang->terjual }}</td>
                            <td class="text-right tabular-nums">@rupiah($barang->penjualan)</td>
                            <td class="text-right tabular-nums">@rupiah($barang->hpp)</td>
                            <td class="text-right font-medium tabular-nums">@rupiah($barang->laba)</td>
                            <td class="text-right tabular-nums">{{ $barang->penjualan ? number_format($barang->laba / $barang->penjualan * 100, 1, ',', '.') : 0 }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-neutral-500">Tidak ada penjualan.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <p class="mt-2 text-xs text-neutral-500">Laba per barang belum dipotong diskon. Laba kotor total di atas sudah.</p>
        </section>

        <section class="kartu xl:col-span-2">
            <h2 class="mb-3 font-semibold text-neutral-900">Stok menipis (saat ini)</h2>
            @include('stok._daftar-menipis', ['stokMenipis' => $stokMenipis])
        </section>
    </div>
</x-layouts.app>
