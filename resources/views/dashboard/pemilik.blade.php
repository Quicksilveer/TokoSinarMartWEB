<x-layouts.app judul="Beranda pemilik">
    <x-slot:aksi>
        <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2">
            <label for="tanggal" class="sr-only">Tanggal</label>
            <input id="tanggal" type="date" name="tanggal" value="{{ $tanggal->toDateString() }}" class="isian py-1.5">
            <button class="tombol tombol-sekunder py-1.5">Tampilkan</button>
        </form>
    </x-slot:aksi>

    <p class="text-sm text-neutral-500">
        Ringkasan {{ $tanggal->translatedFormat('l, d F Y') }}.
        @if ($ringkasan['jumlah_transaksi'] === 0 && $tanggalTransaksiTerakhir)
            Belum ada transaksi pada tanggal ini -
            <a class="font-medium text-neutral-800 underline" href="{{ route('dashboard', ['tanggal' => \Illuminate\Support\Carbon::parse($tanggalTransaksiTerakhir)->toDateString()]) }}">lihat tanggal transaksi terakhir</a>.
        @endif
    </p>

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan penjualan">
        <x-stat label="Penjualan" :nilai="'Rp'.number_format($ringkasan['penjualan'], 0, ',', '.')" keterangan="Transaksi lunas, tanpa yang dobel" nada="baik" />
        <x-stat label="Jumlah transaksi" :nilai="$ringkasan['jumlah_transaksi']" :keterangan="$jumlahDugaanDuplikat ? $jumlahDugaanDuplikat.' diduga dobel.' : 'Tidak ada transaksi dobel.'" :nada="$jumlahDugaanDuplikat ? 'bahaya' : 'netral'" :tautan="$jumlahDugaanDuplikat ? route('transaksi.index', ['tanggal' => $tanggal->toDateString(), 'hanya_duplikat' => 1]) : null" />
        <x-stat label="Laba kotor" :nilai="'Rp'.number_format($ringkasan['laba_kotor'], 0, ',', '.')" :keterangan="'Penjualan dikurangi modal barang Rp'.number_format($ringkasan['hpp'], 0, ',', '.')" />
        <x-stat label="Barang masuk yang perlu dicek" :nilai="$penerimaanMenunggu->count()" :keterangan="$jumlahReturMenunggu.' retur menunggu persetujuan.'" :nada="$penerimaanMenunggu->isNotEmpty() ? 'peringatan' : 'netral'" :tautan="route('penerimaan.index', ['status' => 'menunggu'])" />
    </section>

    <div class="grid gap-6 xl:grid-cols-2">
        <section class="kartu">
            <h2 class="mb-3 font-semibold text-neutral-900">Barang terlaris</h2>
            @if ($ringkasan['terlaris']->isEmpty())
                <p class="text-sm text-neutral-500">Belum ada penjualan di tanggal ini.</p>
            @else
                @php $maks = max(1, (int) $ringkasan['terlaris']->max('terjual')); @endphp
                <ol class="space-y-3">
                    @foreach ($ringkasan['terlaris'] as $barang)
                        <li>
                            <div class="flex justify-between text-sm">
                                <span class="font-medium">{{ $barang->nama }}</span>
                                <span class="text-neutral-500 tabular-nums">{{ $barang->terjual }} terjual · laba @rupiah($barang->laba)</span>
                            </div>
                            <div class="mt-1 h-2 rounded-full bg-neutral-100">
                                <div class="h-2 rounded-full bg-black" style="width: {{ round($barang->terjual / $maks * 100) }}%"></div>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>

        <section class="kartu">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="font-semibold text-neutral-900">Stok menipis</h2>
                <a href="{{ route('stok.index', ['menipis' => 1]) }}" class="text-sm font-medium underline">Semua</a>
            </div>
            @include('stok._daftar-menipis', ['stokMenipis' => $stokMenipis])
        </section>

        <section class="kartu">
            <h2 class="mb-3 font-semibold text-neutral-900">Barang masuk yang perlu dicek</h2>
            @include('penerimaan._daftar-menunggu', ['penerimaanMenunggu' => $penerimaanMenunggu])
        </section>

        <section class="kartu">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="font-semibold text-neutral-900">Shift dengan selisih kas</h2>
                <a href="{{ route('shift.index') }}" class="text-sm font-medium underline">Semua shift</a>
            </div>
            @forelse ($shiftBerselisih as $shift)
                <a href="{{ route('shift.show', $shift) }}" class="flex items-center justify-between border-b border-neutral-100 py-2 text-sm last:border-0 hover:bg-neutral-50">
                    <span>{{ $shift->kasir->nama }} · {{ $shift->waktu_buka->translatedFormat('d M Y H:i') }}</span>
                    <x-lencana nada="bahaya">@rupiah($shift->selisih)</x-lencana>
                </a>
            @empty
                <p class="text-sm text-neutral-500">Tidak ada shift dengan selisih.</p>
            @endforelse
        </section>
    </div>
</x-layouts.app>
