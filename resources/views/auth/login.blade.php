<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Sinar Mart</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-latar px-4 font-sans text-neutral-800">
    <main class="w-full max-w-sm">
        <form method="POST" action="{{ route('login.store') }}" class="kartu space-y-4">
            @csrf
            <h1 class="border-b border-garis pb-2 text-center text-xl font-bold text-black">Login Toko Sinar Mart</h1>

            @if (session('status'))
                <p class="rounded bg-neutral-100 px-3 py-2 text-sm text-black" role="status">{{ session('status') }}</p>
            @endif

            @error('username')
                <p class="rounded bg-neutral-100 px-3 py-2 text-sm text-black" role="alert">{{ $message }}</p>
            @enderror

            <div>
                <label for="username" class="label">Username</label>
                <input id="username" name="username" type="text" value="{{ old('username') }}" required autofocus autocomplete="username" class="isian">
            </div>

            <div>
                <label for="password" class="label">Password</label>
                <input id="password" name="password" type="password" required autocomplete="current-password" class="isian">
            </div>

            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="ingat" value="1"> Ingat saya
            </label>

            <button type="submit" class="tombol tombol-utama w-full">Login</button>
        </form>
    </main>
</body>
</html>
