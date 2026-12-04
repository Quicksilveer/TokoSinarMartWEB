<x-layouts.app judul="Buat pesanan ke pemasok">
    <form method="POST" action="{{ route('pesanan.store') }}" class="space-y-6">
        @csrf
        <section class="kartu grid gap-4 sm:grid-cols-2">
            <div>
                <label for="pemasok_id" class="label">Pemasok tetap</label>
                <select id="pemasok_id" name="pemasok_id" required class="isian">
                    <option value="">Pilih pemasok…</option>
                    @foreach ($daftarPemasok as $pemasok)
                        <option value="{{ $pemasok->id }}" @selected((int) old('pemasok_id') === $pemasok->id)>{{ $pemasok->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="catatan" class="label">Catatan</label>
                <input id="catatan" name="catatan" value="{{ old('catatan') }}" class="isian">
            </div>
        </section>

        <section class="kartu overflow-x-auto">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="font-semibold text-neutral-900">Barang dipesan <span class="text-sm font-normal text-neutral-500">(terisi otomatis dari stok menipis)</span></h2>
                <button type="button" class="tombol tombol-sekunder py-1.5" data-tambah-baris="baris-po">+ Tambah baris</button>
            </div>
            <table class="tabel">
                <thead><tr><th>Barang</th><th>Jumlah</th><th></th></tr></thead>
                <tbody id="baris-po" class="divide-y divide-neutral-100">
                    @foreach (old('item', $itemAwal ?: [[]]) as $indeks => $item)
                        @include('pesanan._baris', ['indeks' => $indeks, 'item' => $item])
                    @endforeach
                </tbody>
            </table>
            <template id="baris-po-templat">@include('pesanan._baris', ['indeks' => '__INDEKS__', 'item' => []])</template>
        </section>

        <div class="flex gap-2">
            <button class="tombol tombol-utama">Simpan pesanan</button>
            <a href="{{ route('pesanan.index') }}" class="tombol tombol-sekunder">Batal</a>
        </div>
    </form>
</x-layouts.app>
