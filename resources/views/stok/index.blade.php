<x-layouts.app judul="Stok">
    <x-slot:aksi>
        <a href="{{ route('pesanan.create') }}" class="tombol tombol-utama">Buat PO</a>
        @if ($hanyaMenipis)
            <a href="{{ route('stok.index') }}" class="tombol tombol-sekunder">Tampilkan semua</a>
        @else
            <a href="{{ route('stok.index', ['menipis' => 1]) }}" class="tombol tombol-sekunder">Hanya stok menipis ({{ $jumlahMenipis }})</a>
        @endif
    </x-slot:aksi>

    @if ($jumlahMenipis > 0)
        <div class="rounded-lg border border-neutral-200 bg-neutral-50 px-4 py-3 text-sm text-black" role="alert">
            <strong>{{ $jumlahMenipis }} barang</strong> mencapai atau di bawah stok minimum. Kolom <em>Menunggu verifikasi</em> menunjukkan barang yang sudah datang
            tetapi belum menambah stok, agar pesanan ulang tidak berlebihan.
        </div>
    @endif

    <div class="kartu overflow-x-auto p-0">
        <table class="tabel">
            <thead>
                <tr>
                    <th>Kode</th><th>Nama</th><th class="text-right">Stok</th><th class="text-right">Stok min.</th>
                    <th class="text-right">Menunggu verifikasi</th><th class="text-right">Saran pesan</th><th>Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-100">
                @forelse ($daftarBarang as $barang)
                    @php
                        $menunggu = (int) $barang->menunggu_verifikasi;
                        $saranPesan = max(0, $barang->stok_minimum * 2 - $barang->stok - $menunggu);
                    @endphp
                    <tr @class(['bg-neutral-50' => $barang->isStokMenipis()])>
                        <td class="font-mono text-xs">{{ $barang->kode }}</td>
                        <td class="font-medium">{{ $barang->nama }}</td>
                        <td class="text-right tabular-nums">{{ $barang->stok }}</td>
                        <td class="text-right tabular-nums">{{ $barang->stok_minimum }}</td>
                        <td class="text-right tabular-nums">{{ $menunggu ?: '-' }}</td>
                        <td class="text-right tabular-nums">{{ $barang->isStokMenipis() ? $saranPesan : '-' }}</td>
                        <td>
                            @if ($barang->isStokMenipis())
                                <x-lencana nada="bahaya">Stok menipis</x-lencana>
                                @if ($menunggu && $barang->stok + $menunggu >= $barang->stok_minimum)
                                    <x-lencana nada="info">Tertutup penerimaan</x-lencana>
                                @endif
                            @else
                                <x-lencana nada="baik">Aman</x-lencana>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-neutral-500">Tidak ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="text-xs text-neutral-500">Saran pesan dihitung dari 2 kali stok minimum, dikurangi stok sekarang dan barang yang masih menunggu dicek.</p>
</x-layouts.app>
