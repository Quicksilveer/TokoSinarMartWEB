@props(['judul'])

@php
    $pengguna = auth()->user();
    $peran = $pengguna->peran->value;
    $menu = [
        ['Beranda', 'dashboard', ['pemilik', 'admin_gudang', 'kasir']],
        ['Pesanan, Barang Masuk & Utang', 'pemasok.beranda', ['pemasok']],
        ['Shift Saya', 'kasir.shift', ['kasir']],
        ['Jualan', 'kasir.transaksi.create', ['kasir']],
        ['Riwayat Jualan', 'kasir.transaksi.index', ['kasir']],
        ['Retur Pembeli', 'kasir.retur.index', ['kasir']],
        ['Data Barang', 'barang.index', ['pemilik', 'admin_gudang']],
        ['Stok', 'stok.index', ['pemilik', 'admin_gudang']],
        ['Pesan ke Pemasok', 'pesanan.index', ['pemilik', 'admin_gudang']],
        ['Barang Masuk', 'penerimaan.index', ['pemilik', 'admin_gudang']],
        ['Utang Pemasok', 'utang.index', ['pemilik', 'admin_gudang']],
        ['Barang Rusak', 'kerugian.index', ['pemilik', 'admin_gudang']],
        ['Cek Transaksi', 'transaksi.index', ['pemilik']],
        ['Setujui Retur', 'retur.index', ['pemilik']],
        ['Tutup Shift', 'shift.index', ['pemilik']],
        ['Laporan', 'laporan.index', ['pemilik']],
        ['Riwayat Perubahan', 'jejak.index', ['pemilik']],
    ];
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $judul }} - Sinar Mart</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-latar font-sans text-neutral-800">
    <nav class="flex flex-wrap items-center justify-between gap-2 bg-black px-4 py-3 text-white print:hidden">
        <a href="{{ route('dashboard') }}" class="text-lg font-bold">Toko Sinar Mart</a>
        <div class="flex items-center gap-3 text-sm">
            <span>Halo, {{ $pengguna->nama }} ({{ $pengguna->peran->label() }})</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="rounded bg-white px-3 py-1 text-black hover:bg-neutral-50">Logout</button>
            </form>
        </div>
    </nav>

    <div class="flex flex-col md:flex-row">
        <aside class="border-b border-garis bg-white md:min-h-screen md:w-52 md:border-r md:border-b-0 print:hidden">
            <ul class="flex flex-wrap md:block">
                @foreach ($menu as [$label, $rute, $boleh])
                    @if (in_array($peran, $boleh, true))
                        <li>
                            <a href="{{ route($rute) }}" @class([
                                'block border-b border-neutral-100 px-4 py-2 text-sm',
                                'bg-neutral-100 font-bold text-black' => request()->routeIs($rute),
                                'hover:bg-neutral-100' => ! request()->routeIs($rute),
                            ])>{{ $label }}</a>
                        </li>
                    @endif
                @endforeach
            </ul>
        </aside>

        <main class="flex-1 space-y-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h1 class="text-xl font-bold">{{ $judul }}</h1>
                @isset($aksi)
                    <div class="flex flex-wrap items-center gap-2 print:hidden">{{ $aksi }}</div>
                @endisset
            </div>

            @if (session('status'))
                <div class="rounded border border-neutral-300 bg-neutral-100 px-4 py-2 text-sm text-black" role="status">{{ session('status') }}</div>
            @endif

            @if ($errors->any())
                <div class="rounded border border-neutral-300 bg-neutral-100 px-4 py-2 text-sm text-black" role="alert">
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $pesan)
                            <li>{{ $pesan }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>

    <footer class="border-t border-garis bg-white py-3 text-center text-xs text-neutral-500 print:hidden">
        &copy; 2026 Toko Sinar Mart
    </footer>
</body>
</html>
