<x-layouts.app judul="Jualan">
    <x-slot:aksi>
        <span class="text-sm text-neutral-500">Shift {{ $shift->nomorShift() }} · modal @rupiah($shift->modal_awal)</span>
    </x-slot:aksi>

    <form method="POST" action="{{ route('kasir.transaksi.store') }}" id="form-kasir" class="grid gap-6 xl:grid-cols-3">
        @csrf
        <input type="hidden" name="kunci_idempoten" value="{{ old('kunci_idempoten', $kunciIdempoten) }}">

        <section class="kartu space-y-4 xl:col-span-2">
            <div>
                <label for="pindai" class="label">Scan barcode atau ketik nama barang, lalu tekan Enter</label>
                <input id="pindai" list="daftar-barang" class="isian text-base" autocomplete="off" autofocus placeholder="mis. B001 atau teh">
                <datalist id="daftar-barang">
                    @foreach ($daftarBarang as $barang)
                        <option value="{{ $barang->kode }}">{{ $barang->nama }}, Rp{{ number_format($barang->harga_jual, 0, ',', '.') }} (stok {{ $barang->stok }})</option>
                    @endforeach
                </datalist>
                <p id="pesan-pindai" class="mt-1 text-sm text-black" role="status" aria-live="polite"></p>
            </div>

            <div class="overflow-x-auto">
                <table class="tabel">
                    <thead><tr><th>Barang</th><th class="text-right">Harga</th><th>Jumlah</th><th class="text-right">Subtotal</th><th><span class="sr-only">Hapus</span></th></tr></thead>
                    <tbody id="keranjang" class="divide-y divide-neutral-100"></tbody>
                </table>
                <p id="keranjang-kosong" class="py-6 text-center text-sm text-neutral-500">Keranjang kosong.</p>
            </div>
        </section>

        <section class="kartu space-y-4">
            <dl class="space-y-1 text-sm">
                <div class="flex justify-between"><dt>Subtotal</dt><dd id="subtotal" class="tabular-nums">Rp0</dd></div>
                <div class="flex justify-between"><dt>Diskon (5% kalau belanja &gt; Rp100.000)</dt><dd id="diskon" class="tabular-nums">-Rp0</dd></div>
                <div class="flex justify-between border-t border-neutral-200 pt-2 text-xl font-semibold"><dt>TOTAL</dt><dd id="total" class="tabular-nums">Rp0</dd></div>
            </dl>

            <fieldset>
                <legend class="label">Metode bayar</legend>
                <div class="grid grid-cols-3 gap-2 text-sm">
                    @foreach (\App\Enums\MetodeBayar::cases() as $metode)
                        <label class="flex items-center gap-1 rounded-lg border border-neutral-300 p-2"><input type="radio" name="metode_bayar" value="{{ $metode->value }}" @checked(old('metode_bayar', 'tunai') === $metode->value)> {{ $metode->label() }}</label>
                    @endforeach
                </div>
            </fieldset>

            <div id="isian-tunai">
                <label for="nominal_bayar" class="label">Uang diterima (Rp)</label>
                <input id="nominal_bayar" name="nominal_bayar" type="number" min="0" value="{{ old('nominal_bayar') }}" class="isian text-base">
                <p class="mt-1 text-sm">Kembalian: <strong id="kembalian" class="tabular-nums">Rp0</strong></p>
            </div>

            <div id="isian-nontunai" class="hidden">
                <label for="referensi_bayar" class="label">No. referensi QRIS / transfer</label>
                <input id="referensi_bayar" name="referensi_bayar" value="{{ old('referensi_bayar') }}" class="isian">
                <p class="mt-1 text-xs text-neutral-500">Isi setelah bukti bayar masuk. Transaksi langsung tercatat lunas.</p>
            </div>

            <details class="rounded-md border border-garis p-3 text-sm" @if (old('diskon_khusus')) open @endif>
                <summary class="font-medium text-neutral-700">Diskon khusus (perlu izin pemilik)</summary>
                <div class="mt-3 space-y-3">
                    <div>
                        <label for="diskon_khusus" class="label">Potongan tambahan (Rp)</label>
                        <input id="diskon_khusus" name="diskon_khusus" type="number" min="0" value="{{ old('diskon_khusus') }}" class="isian">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="otorisasi_username" class="label">Username pemilik</label>
                            <input id="otorisasi_username" name="otorisasi_username" value="{{ old('otorisasi_username') }}" autocomplete="off" class="isian">
                        </div>
                        <div>
                            <label for="otorisasi_password" class="label">Password pemilik</label>
                            <input id="otorisasi_password" name="otorisasi_password" type="password" autocomplete="off" class="isian">
                        </div>
                    </div>
                    <p class="text-xs text-neutral-500">Pemilik yang mengetik sendiri. Kasir tidak bisa memberi diskon lain selain 5% otomatis.</p>
                </div>
            </details>

            <button id="tombol-bayar" class="tombol tombol-hijau w-full py-3 text-base" disabled>Simpan dan cetak struk</button>
            <p class="text-xs text-neutral-500">Stok baru berkurang setelah transaksi disimpan.</p>
        </section>
    </form>

    @php
        $keranjangAwal = collect(old('item', []))->map(fn (array $item): array => [$item['kode_barang'], (int) $item['jumlah']])->values();
        $barangPerKode = $daftarBarang->keyBy('kode');
    @endphp

    <script type="module">
        const daftarBarang = @json($barangPerKode);
        const keranjang = new Map(@json($keranjangAwal));
        const rupiah = (n) => (n < 0 ? '-' : '') + 'Rp' + Math.abs(n).toLocaleString('id-ID');
        const el = (id) => document.getElementById(id);

        function cariBarang(teks) {
            const kata = teks.trim().toLowerCase();
            if (!kata) return null;
            const persis = Object.values(daftarBarang).find((b) => b.kode.toLowerCase() === kata);
            if (persis) return persis;
            const cocok = Object.values(daftarBarang).filter((b) => b.nama.toLowerCase().includes(kata));
            return cocok.length === 1 ? cocok[0] : null;
        }

        function gambar() {
            const tbody = el('keranjang');
            tbody.innerHTML = '';
            let subtotal = 0;
            let indeks = 0;

            for (const [kode, jumlah] of keranjang) {
                const barang = daftarBarang[kode];
                const baris = barang.harga_jual * jumlah;
                subtotal += baris;
                const melebihi = jumlah > barang.stok;
                tbody.insertAdjacentHTML('beforeend', `
                    <tr class="${melebihi ? 'bg-neutral-50' : ''}">
                        <td><span class="font-mono text-xs text-neutral-500">${kode}</span> ${barang.nama}
                            ${melebihi ? '<p class="text-xs text-black">Jumlah melebihi stok yang tersedia (' + barang.stok + ')</p>' : ''}
                            <input type="hidden" name="item[${indeks}][kode_barang]" value="${kode}"></td>
                        <td class="text-right tabular-nums">${rupiah(barang.harga_jual)}</td>
                        <td><input type="number" min="1" aria-label="Jumlah ${barang.nama}" name="item[${indeks}][jumlah]" value="${jumlah}" data-kode="${kode}" class="isian w-20"></td>
                        <td class="text-right tabular-nums">${rupiah(baris)}</td>
                        <td><button type="button" data-batal="${kode}" class="tombol tombol-sekunder px-2 py-1" aria-label="Batalkan ${barang.nama}">✕</button></td>
                    </tr>`);
                indeks++;
            }

            const diskonKhusus = Math.max(0, parseInt(el('diskon_khusus').value || '0', 10));
            const diskon = Math.min(subtotal, (subtotal > {{ \App\Services\SimpanTransaksi::BATAS_DISKON }} ? Math.round(subtotal * {{ \App\Services\SimpanTransaksi::PERSEN_DISKON }} / 100) : 0) + diskonKhusus);
            const total = subtotal - diskon;
            const tunai = document.querySelector('input[name=metode_bayar]:checked')?.value === 'tunai';
            const bayar = parseInt(el('nominal_bayar').value || '0', 10);

            el('subtotal').textContent = rupiah(subtotal);
            el('diskon').textContent = rupiah(-diskon);
            el('total').textContent = rupiah(total);
            el('kembalian').textContent = rupiah(Math.max(0, bayar - total));
            el('keranjang-kosong').classList.toggle('hidden', keranjang.size > 0);
            el('isian-tunai').classList.toggle('hidden', !tunai);
            el('isian-nontunai').classList.toggle('hidden', tunai);
            el('tombol-bayar').disabled = keranjang.size === 0;
        }

        el('pindai').addEventListener('keydown', (event) => {
            if (event.key !== 'Enter') return;
            event.preventDefault();
            const barang = cariBarang(event.target.value);
            el('pesan-pindai').textContent = barang ? '' : 'Barangnya tidak ketemu, atau ada beberapa yang mirip. Coba ketik lebih lengkap.';
            if (barang) {
                keranjang.set(barang.kode, (keranjang.get(barang.kode) ?? 0) + 1);
                event.target.value = '';
                gambar();
            }
        });

        el('keranjang').addEventListener('change', (event) => {
            const kode = event.target.dataset.kode;
            if (kode) {
                keranjang.set(kode, Math.max(1, parseInt(event.target.value || '1', 10)));
                gambar();
            }
        });

        el('keranjang').addEventListener('click', (event) => {
            const kode = event.target.closest('[data-batal]')?.dataset.batal;
            if (kode) {
                keranjang.delete(kode);
                gambar();
            }
        });

        document.querySelectorAll('input[name=metode_bayar]').forEach((r) => r.addEventListener('change', gambar));
        el('nominal_bayar').addEventListener('input', gambar);
        el('diskon_khusus').addEventListener('input', gambar);
        el('form-kasir').addEventListener('submit', () => { el('tombol-bayar').disabled = true; });
        gambar();
    </script>
</x-layouts.app>
