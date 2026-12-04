<x-layouts.app judul="Catat barang masuk">
    <form method="POST" action="{{ route('penerimaan.store') }}" class="space-y-6">
        @csrf

        <section class="kartu grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <label for="pesanan_pembelian_id" class="label">Nomor PO (opsional)</label>
                <select id="pesanan_pembelian_id" name="pesanan_pembelian_id" class="isian" onchange="if (this.value) { window.location = '{{ route('penerimaan.create') }}?po=' + this.value }">
                    <option value="">Tanpa PO</option>
                    @foreach ($daftarPesanan as $po)
                        <option value="{{ $po->id }}" @selected((int) old('pesanan_pembelian_id', $pesanan?->id) === $po->id)>{{ $po->no_po }} - {{ $po->pemasok->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="no_faktur" class="label">Nomor faktur</label>
                <input id="no_faktur" name="no_faktur" value="{{ old('no_faktur') }}" required class="isian">
            </div>
            <div>
                <label for="pemasok_id" class="label">Pemasok</label>
                <select id="pemasok_id" name="pemasok_id" required class="isian">
                    <option value="">Pilih pemasok…</option>
                    @foreach ($daftarPemasok as $pemasok)
                        <option value="{{ $pemasok->id }}" @selected((int) old('pemasok_id', $pesanan?->pemasok_id) === $pemasok->id)>{{ $pemasok->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="tanggal" class="label">Tanggal terima</label>
                <input id="tanggal" name="tanggal" type="date" value="{{ old('tanggal', today()->toDateString()) }}" required class="isian">
            </div>
            <div>
                <label for="status_bayar" class="label">Pembayaran ke pemasok</label>
                <select id="status_bayar" name="status_bayar" required class="isian">
                    @foreach ($statusBayar as $status)
                        <option value="{{ $status->value }}" @selected(old('status_bayar') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="jatuh_tempo" class="label">Jatuh tempo (utang; kosong = 30 hari)</label>
                <input id="jatuh_tempo" name="jatuh_tempo" type="date" value="{{ old('jatuh_tempo') }}" class="isian">
            </div>
        </section>

        <section class="kartu overflow-x-auto">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="font-semibold text-neutral-900">Cocokkan barang dengan faktur</h2>
                <button type="button" class="tombol tombol-sekunder py-1.5" data-tambah-baris="baris-item">+ Tambah baris</button>
            </div>
            <table class="tabel">
                <thead><tr><th>Barang</th><th>Di faktur</th><th>Bagus</th><th>Rusak</th><th>Catatan kondisi</th><th></th></tr></thead>
                <tbody id="baris-item" class="divide-y divide-neutral-100">
                    @foreach (old('item', $itemAwal) as $indeks => $item)
                        @include('penerimaan._baris', ['indeks' => $indeks, 'item' => $item])
                    @endforeach
                </tbody>
            </table>
            <template id="baris-item-templat">
                @include('penerimaan._baris', ['indeks' => '__INDEKS__', 'item' => []])
            </template>
            <p class="mt-3 text-xs text-neutral-500">Kalau jumlahnya cocok dengan faktur dan tidak ada yang rusak, stok langsung ditambah. Kalau ada yang rusak atau kurang, pemilik yang memutuskan dulu.</p>
        </section>

        <div class="flex gap-2">
            <button class="tombol tombol-utama">Simpan</button>
            <a href="{{ route('penerimaan.index') }}" class="tombol tombol-sekunder">Batal</a>
        </div>
    </form>
</x-layouts.app>
