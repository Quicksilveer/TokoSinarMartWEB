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
        <form method="POST" action="{{ route('kasir.retur.store') }}" class="kartu max-w-5xl space-y-4">
            @csrf
            <input type="hidden" name="no_transaksi" value="{{ $transaksi->no_transaksi }}">
            <p class="text-sm">
                Transaksi <strong>{{ $transaksi->no_transaksi }}</strong> · {{ $transaksi->waktu->format('d/m/Y H:i') }} ·
                batas retur {{ $batas->format('d/m/Y') }}
                @if (now()->lessThanOrEqualTo($batas))<x-lencana nada="baik">dalam batas waktu</x-lencana>@else<x-lencana nada="bahaya">melewati batas 2 hari</x-lencana>@endif
            </p>
            <p class="text-sm text-neutral-600">Isi jumlah untuk setiap barang yang mau diretur. Barang dengan jumlah 0 tidak ikut diretur.</p>
            <div class="overflow-x-auto">
                <table class="tabel">
                    <thead><tr><th>Barang</th><th class="text-right">Dibeli</th><th>Jumlah retur</th><th>Kondisi / alasan</th><th>Keterangan</th><th>Layak jual?</th></tr></thead>
                    <tbody class="divide-y divide-neutral-100">
                        @foreach ($transaksi->detail as $i => $detail)
                            <tr>
                                <td>
                                    {{ $detail->barang->nama }}
                                    <input type="hidden" name="barang[{{ $i }}][kode_barang]" value="{{ $detail->kode_barang }}">
                                </td>
                                <td class="text-right tabular-nums">{{ $detail->jumlah }}</td>
                                <td><input aria-label="Jumlah retur {{ $detail->barang->nama }}" name="barang[{{ $i }}][jumlah]" type="number" min="0" max="{{ $detail->jumlah }}" value="{{ old("barang.$i.jumlah", 0) }}" class="isian w-24"></td>
                                <td>
                                    <select aria-label="Alasan {{ $detail->barang->nama }}" name="barang[{{ $i }}][alasan]" class="isian">
                                        @foreach (['rusak' => 'Rusak', 'kedaluwarsa' => 'Kedaluwarsa', 'salah_beli' => 'Salah beli'] as $nilai => $teks)
                                            <option value="{{ $nilai }}" @selected(old("barang.$i.alasan") === $nilai)>{{ $teks }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td><input aria-label="Keterangan {{ $detail->barang->nama }}" name="barang[{{ $i }}][keterangan]" value="{{ old("barang.$i.keterangan") }}" class="isian" placeholder="mis. botol bocor"></td>
                                <td>
                                    <select aria-label="Layak jual {{ $detail->barang->nama }}" name="barang[{{ $i }}][layak_jual]" class="isian">
                                        <option value="0" @selected(old("barang.$i.layak_jual", '0') === '0')>Tidak</option>
                                        <option value="1" @selected(old("barang.$i.layak_jual") === '1')>Ya</option>
                                    </select>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="max-w-xs">
                <label for="tindakan" class="label">Tindakan</label>
                <select id="tindakan" name="tindakan" required class="isian">
                    <option value="uang_kembali">Kembalikan uang</option>
                    <option value="tukar_barang">Tukar barang</option>
                </select>
            </div>
            <button class="tombol tombol-utama">Kirim ke pemilik</button>
        </form>
    @endif
</x-layouts.app>
