<tr>
    <td>
        <label class="sr-only" for="item-{{ $indeks }}-barang">Barang</label>
        <select id="item-{{ $indeks }}-barang" name="item[{{ $indeks }}][kode_barang]" required class="isian min-w-48">
            <option value="">Pilih barang…</option>
            @foreach ($daftarBarang as $barang)
                <option value="{{ $barang->kode }}" @selected(($item['kode_barang'] ?? null) === $barang->kode)>{{ $barang->kode }} - {{ $barang->nama }}</option>
            @endforeach
        </select>
    </td>
    <td><input aria-label="Jumlah faktur" type="number" min="1" name="item[{{ $indeks }}][jumlah_faktur]" value="{{ $item['jumlah_faktur'] ?? '' }}" required class="isian w-24"></td>
    <td><input aria-label="Jumlah bagus" type="number" min="0" name="item[{{ $indeks }}][jumlah_baik]" value="{{ $item['jumlah_baik'] ?? '' }}" required class="isian w-24"></td>
    <td><input aria-label="Jumlah rusak" type="number" min="0" name="item[{{ $indeks }}][jumlah_rusak]" value="{{ $item['jumlah_rusak'] ?? 0 }}" required class="isian w-24"></td>
    <td><input aria-label="Catatan kondisi" name="item[{{ $indeks }}][catatan]" value="{{ $item['catatan'] ?? '' }}" class="isian min-w-40" placeholder="mis. 2 botol penyok"></td>
    <td><button type="button" class="tombol tombol-sekunder px-2 py-1" data-hapus-baris aria-label="Hapus baris">✕</button></td>
</tr>
