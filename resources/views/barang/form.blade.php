@php
    $isTambah = ! $barang->exists;
    $isPemilik = auth()->user()->isPemilik();
@endphp

<x-layouts.app :judul="$isTambah ? 'Tambah barang' : 'Ubah barang '.$barang->kode">
    <form method="POST" action="{{ $isTambah ? route('barang.store') : route('barang.update', $barang) }}" class="kartu max-w-3xl space-y-5">
        @csrf
        @unless ($isTambah) @method('PUT') @endunless

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="kode" class="label">Kode barang (barcode)</label>
                <input id="kode" name="kode" value="{{ old('kode', $barang->kode) }}" class="isian font-mono" maxlength="20" @if ($isTambah) required @else disabled @endif>
                @unless ($isTambah)<p class="mt-1 text-xs text-neutral-500">Kode tidak bisa diubah setelah disimpan.</p>@endunless
            </div>
            <div>
                <label for="nama" class="label">Nama barang</label>
                <input id="nama" name="nama" value="{{ old('nama', $barang->nama) }}" required class="isian">
            </div>
            <div>
                <label for="kategori" class="label">Kategori</label>
                <input id="kategori" name="kategori" value="{{ old('kategori', $barang->kategori) }}" required class="isian" list="daftar-kategori">
                <datalist id="daftar-kategori">
                    @foreach (['Sembako', 'Minuman', 'Makanan Ringan', 'Perlengkapan Mandi', 'Rumah Tangga'] as $kategori)
                        <option value="{{ $kategori }}">
                    @endforeach
                </datalist>
            </div>
            <div>
                <label for="satuan" class="label">Satuan</label>
                <input id="satuan" name="satuan" value="{{ old('satuan', $barang->satuan) }}" required class="isian" placeholder="botol, kg, bungkus">
            </div>
            <div>
                <label for="harga_beli" class="label">Harga beli (Rp)</label>
                <input id="harga_beli" name="harga_beli" type="number" min="1" value="{{ old('harga_beli', $barang->harga_beli) }}" required class="isian">
            </div>
            @if ($isTambah)
                <div>
                    <label for="stok" class="label">Stok awal</label>
                    <input id="stok" name="stok" type="number" min="0" value="{{ old('stok', 0) }}" required class="isian">
                </div>
            @else
                <div>
                    <span class="label">Stok saat ini</span>
                    <p class="isian bg-neutral-50">{{ $barang->stok }} {{ $barang->satuan }}</p>
                    <p class="mt-1 text-xs text-neutral-500">Stok hanya berubah lewat barang masuk, jualan, dan retur.</p>
                </div>
            @endif
        </div>

        <fieldset class="rounded-lg border border-neutral-200 p-4">
            <legend class="px-1 text-sm font-semibold text-neutral-700">Diatur pemilik</legend>
            @if ($isPemilik)
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="harga_jual" class="label">Harga jual (Rp)</label>
                        <input id="harga_jual" name="harga_jual" type="number" min="1" value="{{ old('harga_jual', $barang->harga_jual) }}" required class="isian">
                    </div>
                    <div>
                        <label for="stok_minimum" class="label">Stok minimum</label>
                        <input id="stok_minimum" name="stok_minimum" type="number" min="0" value="{{ old('stok_minimum', $barang->stok_minimum ?? 0) }}" required class="isian">
                    </div>
                </div>
                <label class="mt-3 flex items-start gap-2 text-sm text-neutral-700">
                    <input type="hidden" name="harga_di_bawah_beli_disetujui" value="0">
                    <input type="checkbox" name="harga_di_bawah_beli_disetujui" value="1" class="mt-0.5 rounded border-neutral-300" @checked(old('harga_di_bawah_beli_disetujui', $barang->harga_di_bawah_beli_disetujui))>
                    Saya pemilik dan setuju harga jual di bawah harga beli.
                </label>
            @else
                <p class="text-sm text-neutral-600">
                    Harga jual: <strong>{{ $isTambah ? 'sama dengan harga beli sampai diatur pemilik' : 'Rp'.number_format($barang->harga_jual, 0, ',', '.') }}</strong> ·
                    Stok minimum: <strong>{{ $isTambah ? '0' : $barang->stok_minimum }}</strong>.
                    Harga jual dan stok minimum diatur pemilik.
                </p>
            @endif
        </fieldset>

        @unless ($isTambah)
            <div>
                <label for="alasan" class="label">Alasan perubahan (masuk riwayat perubahan)</label>
                <input id="alasan" name="alasan" value="{{ old('alasan') }}" class="isian" placeholder="mis. harga dari distributor naik">
            </div>
        @endunless

        <div class="flex gap-2">
            <button class="tombol tombol-utama">Simpan</button>
            <a href="{{ route('barang.index') }}" class="tombol tombol-sekunder">Batal</a>
        </div>
    </form>
</x-layouts.app>
