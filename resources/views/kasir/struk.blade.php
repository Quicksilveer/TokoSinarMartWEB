@php
    $baris = fn (string $kiri, string $kanan, int $lebar = 34): string => $kiri.str_repeat(' ', max(1, $lebar - mb_strlen($kiri) - mb_strlen($kanan))).$kanan;
    $angka = fn (int $nilai): string => number_format($nilai, 0, ',', '.');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Struk {{ $transaksi->no_transaksi }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-neutral-100 py-8 font-sans print:bg-white print:py-0">
    @if (session('status'))
        <p class="mx-auto mb-4 max-w-sm rounded-lg bg-neutral-50 px-3 py-2 text-sm text-black print:hidden" role="status">{{ session('status') }}</p>
    @endif
<pre class="mx-auto w-fit rounded-lg bg-white p-5 font-mono text-xs leading-5 shadow print:shadow-none">
        TOKO SINAR MART
   Jl. Mawar No. 12, Kota Contoh
----------------------------------
No   : {{ $transaksi->no_transaksi }}
Tgl  : {{ $transaksi->waktu->format('d/m/Y H:i') }}
Kasir: {{ $transaksi->shift->kasir->nama }}
----------------------------------
@foreach ($transaksi->detail as $detail)
{{ $baris(\Illuminate\Support\Str::limit($detail->barang->nama, 14, ''), $detail->jumlah.' x '.str_pad($angka($detail->harga_satuan), 6, ' ', STR_PAD_LEFT).' '.str_pad($angka($detail->subtotal()), 7, ' ', STR_PAD_LEFT)) }}
@endforeach
----------------------------------
{{ $baris('Subtotal', $angka($transaksi->subtotal)) }}
@if ($transaksi->diskon)
{{ $baris('Diskon 5%', '-'.$angka($transaksi->diskon)) }}
@endif
{{ $baris('TOTAL', $angka($transaksi->total)) }}
{{ $baris($transaksi->metode_bayar->label(), $angka($transaksi->nominal_bayar)) }}
@if ($transaksi->referensi_bayar)
{{ $baris('Ref', $transaksi->referensi_bayar) }}
@endif
{{ $baris('Kembali', $angka($transaksi->kembalian)) }}
----------------------------------
  Terima kasih, selamat belanja
</pre>
    <div class="mt-4 flex justify-center gap-2 print:hidden">
        <button type="button" onclick="window.print()" class="tombol tombol-utama">Cetak struk</button>
        @if (auth()->user()->peran === \App\Enums\Peran::Kasir)
            <a href="{{ route('kasir.transaksi.create') }}" class="tombol tombol-sekunder">Transaksi baru</a>
        @else
            <a href="{{ route('transaksi.show', $transaksi) }}" class="tombol tombol-sekunder">Kembali</a>
        @endif
    </div>
</body>
</html>
