<x-layouts.app judul="Shift saya">
    @if (! $shift)
        <form method="POST" action="{{ route('kasir.shift.buka') }}" class="kartu max-w-lg space-y-4">
            @csrf
            <h2 class="font-semibold text-neutral-900">Buka shift baru</h2>
            <fieldset>
                <legend class="label">Shift</legend>
                <div class="grid gap-2 sm:grid-cols-2">
                    <label class="flex items-center gap-2 rounded-lg border border-neutral-300 p-3 text-sm"><input type="radio" name="jenis_shift" value="1" @checked(old('jenis_shift', $jenisShiftSaranan) == 1)> Shift 1 (07.00-14.00)</label>
                    <label class="flex items-center gap-2 rounded-lg border border-neutral-300 p-3 text-sm"><input type="radio" name="jenis_shift" value="2" @checked(old('jenis_shift', $jenisShiftSaranan) == 2)> Shift 2 (14.00-21.00)</label>
                </div>
            </fieldset>
            <div>
                <label for="modal_awal" class="label">Modal awal laci (Rp)</label>
                <input id="modal_awal" name="modal_awal" type="number" min="0" value="{{ old('modal_awal', 200000) }}" required class="isian">
            </div>
            <button class="tombol tombol-utama">Buka shift</button>
        </form>
    @else
        <div class="grid gap-6 lg:grid-cols-2">
            <section class="kartu space-y-3">
                <h2 class="font-semibold text-neutral-900">Shift {{ $shift->nomorShift() }} sedang berjalan</h2>
                <dl class="divide-y divide-neutral-100 text-sm">
                    <div class="flex justify-between py-2"><dt>Dibuka</dt><dd>{{ $shift->waktu_buka->format('d/m/Y H:i') }}</dd></div>
                    <div class="flex justify-between py-2"><dt>Modal awal</dt><dd class="tabular-nums">@rupiah($shift->modal_awal)</dd></div>
                    @foreach (\App\Enums\MetodeBayar::cases() as $metode)
                        <div class="flex justify-between py-2"><dt>Penjualan {{ $metode->label() }}</dt><dd class="tabular-nums">@rupiah($ringkasan['penjualan_per_metode'][$metode->value])</dd></div>
                    @endforeach
                    <div class="flex justify-between py-2"><dt>Jumlah transaksi</dt><dd>{{ $ringkasan['jumlah_transaksi'] }}</dd></div>
                    <div class="flex justify-between py-2 font-semibold"><dt>Uang seharusnya (modal + tunai)</dt><dd class="tabular-nums">@rupiah($ringkasan['uang_seharusnya'])</dd></div>
                    @if ($ringkasan['pengeluaran_disetujui'] > 0)
                        <div class="flex justify-between py-2"><dt>Dikurangi uang keluar yang disetujui (termasuk retur)</dt><dd class="tabular-nums">−@rupiah($ringkasan['pengeluaran_disetujui'])</dd></div>
                        <div class="flex justify-between py-2 font-semibold"><dt>Uang yang harus ada di laci</dt><dd class="tabular-nums">@rupiah($ringkasan['uang_seharusnya'] - $ringkasan['pengeluaran_disetujui'])</dd></div>
                    @endif
                </dl>
                <a href="{{ route('kasir.transaksi.create') }}" class="tombol tombol-sekunder">Lanjut transaksi</a>
            </section>

            <form method="POST" action="{{ route('kasir.shift.tutup') }}" class="kartu space-y-4">
                @csrf
                <h2 class="font-semibold text-neutral-900">Tutup shift</h2>
                <div>
                    <label for="uang_fisik" class="label">Uang fisik di laci (Rp)</label>
                    <input id="uang_fisik" name="uang_fisik" type="number" min="0" value="{{ old('uang_fisik') }}" required class="isian">
                </div>
                <fieldset class="space-y-2">
                    <legend class="label">Uang yang diambil dari laci (kalau ada)</legend>
                    @foreach ([0, 1] as $indeks)
                        <div class="grid grid-cols-3 gap-2">
                            <input aria-label="Nominal pengeluaran" name="pengeluaran[{{ $indeks }}][nominal]" type="number" min="1" class="isian" placeholder="Nominal">
                            <input aria-label="Keperluan pengeluaran" name="pengeluaran[{{ $indeks }}][keperluan]" class="isian col-span-2" placeholder="Keperluan, waktu, izin pemilik">
                        </div>
                    @endforeach
                    <p class="text-xs text-neutral-500">Koreksi ini baru dihitung setelah pemilik setuju.</p>
                </fieldset>
                <div>
                    <label for="catatan" class="label">Catatan</label>
                    <textarea id="catatan" name="catatan" rows="2" class="isian">{{ old('catatan') }}</textarea>
                </div>
                <p class="text-xs text-neutral-500">Setelah ditutup, rekap shift dikunci dan tidak bisa diubah lagi.</p>
                <button class="tombol tombol-merah">Tutup shift</button>
            </form>
        </div>
    @endif
</x-layouts.app>
