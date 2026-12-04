<x-layouts.app :judul="'PO '.$pesanan->no_po">
    <x-slot:aksi>
        @if ($pesanan->status === \App\Enums\StatusPesanan::MenungguPenerimaan)
            <a href="{{ route('penerimaan.create', ['po' => $pesanan->id]) }}" class="tombol tombol-utama">Catat barang masuk barang</a>
        @endif
    </x-slot:aksi>

    <section class="kartu grid gap-4 text-sm sm:grid-cols-4">
        <div><p class="text-neutral-500">Pemasok</p><p class="font-medium">{{ $pesanan->pemasok->nama }}</p></div>
        <div><p class="text-neutral-500">Tanggal</p><p class="font-medium">{{ $pesanan->tanggal->format('d/m/Y') }}</p></div>
        <div><p class="text-neutral-500">Status</p><p class="font-medium">{{ $pesanan->status->label() }}</p></div>
        <div><p class="text-neutral-500">Dibuat oleh</p><p class="font-medium">{{ $pesanan->pembuat->nama }}</p></div>
    </section>

    <section class="kartu overflow-x-auto p-0">
        <table class="tabel">
            <thead><tr><th>Barang</th><th class="text-right">Jumlah dipesan</th></tr></thead>
            <tbody class="divide-y divide-neutral-100">
                @foreach ($pesanan->detail as $detail)
                    <tr><td>{{ $detail->kode_barang }} - {{ $detail->barang->nama }}</td><td class="text-right tabular-nums">{{ $detail->jumlah }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </section>

    @if ($pesanan->penerimaan->isNotEmpty())
        <section class="kartu text-sm">
            <h2 class="mb-2 font-semibold text-neutral-900">Penerimaan terkait</h2>
            @foreach ($pesanan->penerimaan as $penerimaan)
                <a class="block underline" href="{{ route('penerimaan.show', $penerimaan) }}">{{ $penerimaan->no_faktur }} ({{ $penerimaan->status_verifikasi->label() }})</a>
            @endforeach
        </section>
    @endif

    @if ($pesanan->status === \App\Enums\StatusPesanan::MenungguPenerimaan)
        <form method="POST" action="{{ route('pesanan.batalkan', $pesanan) }}" class="kartu flex max-w-xl flex-wrap items-end gap-3">
            @csrf
            <div class="grow">
                <label for="alasan" class="label">Batalkan PO, alasan</label>
                <input id="alasan" name="alasan" required class="isian">
            </div>
            <button class="tombol tombol-merah">Batalkan</button>
        </form>
    @endif
</x-layouts.app>
