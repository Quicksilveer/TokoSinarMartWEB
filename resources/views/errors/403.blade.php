<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Akses ditolak · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center bg-neutral-100 px-4 font-sans text-neutral-800 antialiased">
    <main class="kartu max-w-md text-center" role="alert">
        <p class="text-5xl font-bold text-black">403</p>
        <h1 class="mt-2 text-lg font-semibold text-neutral-900">Akses ditolak</h1>
        <p class="mt-2 text-sm text-neutral-600">{{ $exception->getMessage() ?: 'Akses ditolak: Anda tidak memiliki wewenang untuk membuka modul ini' }}</p>
        <a href="{{ route('dashboard') }}" class="tombol tombol-utama mt-5">Kembali ke beranda</a>
    </main>
</body>
</html>
