<tr>
    <td>
        <select aria-label="Barang" name="item[{{ $indeks }}][kode_barang]" required class="isian min-w-48">
            <option value="">Pilih barang…</option>
            @foreach ($daftarBarang as $barang)
                <option value="{{ $barang->kode }}" @selected(($item['kode_barang'] ?? null) === $barang->kode)>{{ $barang->kode }} - {{ $barang->nama }} (stok {{ $barang->stok }}, min. {{ $barang->stok_minimum }})</option>
            @endforeach
        </select>
    </td>
    <td><input aria-label="Jumlah pesanan" type="number" min="1" name="item[{{ $indeks }}][jumlah]" value="{{ $item['jumlah'] ?? '' }}" required class="isian w-28"></td>
    <td><button type="button" class="tombol tombol-sekunder px-2 py-1" data-hapus-baris aria-label="Hapus baris">✕</button></td>
</tr>
