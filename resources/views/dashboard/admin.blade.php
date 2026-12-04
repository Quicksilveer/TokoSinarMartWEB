<x-layouts.app judul="Beranda gudang">
    <x-slot:aksi>
        <a href="{{ route('penerimaan.create') }}" class="tombol tombol-utama">Catat barang masuk</a>
        <a href="{{ route('barang.create') }}" class="tombol tombol-sekunder">Tambah barang</a>
    </x-slot:aksi>

    <section class="grid gap-4 sm:grid-cols-3">
        <x-stat label="Barang aktif" :nilai="$jumlahBarangAktif" :tautan="route('barang.index')" />
        <x-stat label="Stok menipis" :nilai="$stokMenipis->count()" keterangan="Sebaiknya segera dipesan." :nada="$stokMenipis->isNotEmpty() ? 'bahaya' : 'baik'" :tautan="route('stok.index', ['menipis' => 1])" />
        <x-stat label="Barang masuk yang perlu dicek" :nilai="$penerimaanMenunggu->count()" keterangan="Stok ditambah setelah dicek pemilik." :nada="$penerimaanMenunggu->isNotEmpty() ? 'peringatan' : 'netral'" />
    </section>

    <div class="grid gap-6 xl:grid-cols-2">
        <section class="kartu">
            <h2 class="mb-3 font-semibold text-neutral-900">Stok menipis</h2>
            @include('stok._daftar-menipis', ['stokMenipis' => $stokMenipis])
        </section>
        <section class="kartu">
            <h2 class="mb-3 font-semibold text-neutral-900">Barang masuk yang perlu dicek</h2>
            @include('penerimaan._daftar-menunggu', ['penerimaanMenunggu' => $penerimaanMenunggu])
        </section>
    </div>
</x-layouts.app>
