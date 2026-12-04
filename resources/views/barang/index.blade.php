<x-layouts.app judul="Barang">
    <x-slot:aksi>
        <a href="{{ route('barang.create') }}" class="tombol tombol-utama">Tambah barang</a>
    </x-slot:aksi>

    <form method="GET" class="flex flex-wrap items-end gap-3">
        <div class="grow sm:grow-0">
            <label for="cari" class="label">Cari kode / nama</label>
            <input id="cari" name="cari" value="{{ request('cari') }}" class="isian sm:w-64" placeholder="mis. B001 atau beras">
        </div>
        <div>
            <label for="status" class="label">Status</label>
            <select id="status" name="status" class="isian">
                <option value="aktif" @selected($status === 'aktif')>Aktif</option>
                <option value="nonaktif" @selected($status === 'nonaktif')>Nonaktif</option>
                <option value="semua" @selected($status === 'semua')>Semua</option>
            </select>
        </div>
        <button class="tombol tombol-sekunder">Terapkan</button>
    </form>

    <div class="kartu overflow-x-auto p-0">
        <table class="tabel">
            <thead>
                <tr>
                    <th>Kode</th><th>Nama</th><th>Kategori</th>
                    <th class="text-right">Harga beli</th><th class="text-right">Harga jual</th>
                    <th class="text-right">Stok</th><th>Status</th><th><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-100">
                @forelse ($daftarBarang as $barang)
                    <tr @class(['opacity-60' => ! $barang->aktif])>
                        <td class="font-mono text-xs">{{ $barang->kode }}</td>
                        <td class="font-medium">{{ $barang->nama }} <span class="text-xs text-neutral-500">/ {{ $barang->satuan }}</span></td>
                        <td>{{ $barang->kategori }}</td>
                        <td class="text-right tabular-nums">@rupiah($barang->harga_beli)</td>
                        <td class="text-right tabular-nums">
                            @rupiah($barang->harga_jual)
                            @if ($barang->harga_jual < $barang->harga_beli)
                                <x-lencana nada="peringatan" class="ml-1">di bawah beli (disetujui)</x-lencana>
                            @endif
                        </td>
                        <td class="text-right tabular-nums">
                            {{ $barang->stok }}
                            @if ($barang->aktif && $barang->isStokMenipis())
                                <x-lencana nada="bahaya" class="ml-1">menipis</x-lencana>
                            @endif
                        </td>
                        <td>@if ($barang->aktif)<x-lencana nada="baik">Aktif</x-lencana>@else<x-lencana>Nonaktif</x-lencana>@endif</td>
                        <td class="text-right">
                            <div class="flex items-start justify-end gap-2">
                                <a href="{{ route('barang.edit', $barang) }}" class="tombol tombol-sekunder px-3 py-1">Ubah</a>
                                <details class="relative">
                                    <summary class="tombol tombol-sekunder cursor-pointer list-none px-3 py-1">{{ $barang->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</summary>
                                    <form method="POST" action="{{ route('barang.status', $barang) }}" class="absolute right-0 z-10 mt-2 w-64 space-y-2 rounded-lg border border-neutral-200 bg-white p-3 text-left shadow-lg">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="aktif" value="{{ $barang->aktif ? 0 : 1 }}">
                                        <label class="label" for="alasan-{{ $barang->kode }}">Alasan</label>
                                        <input id="alasan-{{ $barang->kode }}" name="alasan" required class="isian" placeholder="{{ $barang->aktif ? 'mis. tidak dijual lagi' : 'mis. dijual kembali' }}">
                                        <button class="tombol {{ $barang->aktif ? 'tombol-merah' : 'tombol-hijau' }} w-full py-1.5">Konfirmasi</button>
                                    </form>
                                </details>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-neutral-500">Tidak ada barang.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $daftarBarang->links() }}
</x-layouts.app>
