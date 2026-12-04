<x-layouts.app judul="Ajukan retur">
    <form method="GET" action="{{ route('kasir.retur.create') }}" class="kartu flex max-w-2xl flex-wrap items-end gap-3">
        <div class="grow">
            <label for="cari_no_transaksi" class="label">Nomor transaksi pada struk</label>
            <input id="cari_no_transaksi" name="no_transaksi" value="{{ $noTransaksi }}" required class="isian font-mono" placeholder="TRX-20261205-0007">
        </div>
        <button class="tombol tombol-sekunder">Cari struk</button>
    </form>

    @if ($noTransaksi && ! $transaksi)
        <p class="rounded-lg border border-neutral-200 bg-neutral-50 px-4 py-3 text-sm text-black" role="alert">Struk dengan nomor {{ $noTransaksi }} tidak ditemukan. Retur hanya bisa diproses dengan struk yang sah.</p>
    @endif

    @if ($transaksi)
        @php $batas = $transaksi->waktu->copy()->addDays(\App\Models\Retur::BATAS_HARI)->endOfDay(); @endphp
        <form method="POST" action="{{ route('kasir.retur.store') }}" class="kartu max-w-2xl space-y-4">
            @csrf
            <input type="hidden" name="no_transaksi" value="{{ $transaksi->no_transaksi }}">
            <p class="text-sm">
                Transaksi <strong>{{ $transaksi->no_transaksi }}</strong> · {{ $transaksi->waktu->format('d/m/Y H:i') }} ·
                batas retur {{ $batas->format('d/m/Y') }}
                @if (now()->lessThanOrEqualTo($batas))<x-lencana nada="baik">dalam batas waktu</x-lencana>@else<x-lencana nada="bahaya">melewati batas 2 hari</x-lencana>@endif
            </p>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="kode_barang" class="label">Barang</label>
                    <select id="kode_barang" name="kode_barang" required class="isian">
                        @foreach ($transaksi->detail as $detail)
                            <option value="{{ $detail->kode_barang }}" @selected(old('kode_barang') === $detail->kode_barang)>{{ $detail->barang->nama }} (dibeli {{ $detail->jumlah }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="jumlah" class="label">Jumlah</label>
                    <input id="jumlah" name="jumlah" type="number" min="1" value="{{ old('jumlah', 1) }}" required class="isian">
                </div>
                <div>
                    <label for="alasan" class="label">Kondisi / alasan</label>
                    <select id="alasan" name="alasan" required class="isian">
                        <option value="rusak">Rusak</option>
                        <option value="kedaluwarsa">Kedaluwarsa</option>
                        <option value="salah_beli">Salah beli</option>
                    </select>
                </div>
                <div>
                    <label for="keterangan" class="label">Keterangan</label>
                    <input id="keterangan" name="keterangan" value="{{ old('keterangan') }}" class="isian" placeholder="mis. botol bocor">
                </div>
                <div>
                    <label for="tindakan" class="label">Tindakan</label>
                    <select id="tindakan" name="tindakan" required class="isian">
                        <option value="uang_kembali">Kembalikan uang</option>
                        <option value="tukar_barang">Tukar barang</option>
                    </select>
                </div>
                <fieldset>
                    <legend class="label">Layak jual kembali?</legend>
                    <label class="mr-4 text-sm"><input type="radio" name="layak_jual" value="1"> Ya</label>
                    <label class="text-sm"><input type="radio" name="layak_jual" value="0" checked> Tidak</label>
                </fieldset>
            </div>
            <button class="tombol tombol-utama">Kirim ke pemilik</button>
        </form>
    @endif
</x-layouts.app>
