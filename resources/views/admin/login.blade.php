<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Masuk Admin — MERSO</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-merso-navy font-sans text-merso-dark antialiased">
    <main class="grid min-h-screen lg:grid-cols-2">
        {{-- Panel identitas --}}
        <section class="relative hidden flex-col justify-between overflow-hidden bg-gradient-to-br from-merso-navy via-merso-primary to-[#2B7FD4] p-12 text-white lg:flex" aria-hidden="true">
            <div class="pointer-events-none absolute -right-20 -top-20 h-72 w-72 rounded-full bg-merso-accent/20 blur-3xl"></div>
            <div class="flex items-center gap-3">
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl glass-secondary text-xl font-extrabold text-merso-navy">M</span>
                <span class="leading-tight">
                    <span class="block text-2xl font-extrabold tracking-[0.18em]">MERSO</span>
                    <span class="block text-[10px] font-semibold uppercase tracking-[0.16em] text-merso-accent">Dashboard Admin</span>
                </span>
            </div>
            <div>
                <h1 class="text-4xl font-extrabold leading-tight">Kelola toko merchandise<br><span class="text-merso-accent">Al-Ma'soem Bandung.</span></h1>
                <p class="mt-4 max-w-md text-white/75">Area terbatas untuk tim pengelola MERSO. Masukkan kredensial admin untuk melanjutkan.</p>
            </div>
            <p class="text-xs text-white/50">Akses tidak sah ke area ini dicatat dan dibatasi berdasarkan role.</p>
        </section>

        {{-- Formulir login --}}
        <section class="flex items-center justify-center bg-merso-light/60 px-4 py-14">
            <div class="w-full max-w-md rounded-[28px] border border-sky-200/70 glass-secondary p-7 shadow-[0_16px_40px_rgba(3,25,91,0.12)] sm:p-9">
                <div class="text-center lg:hidden">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center btn-glass-primary rounded-2xl text-lg font-extrabold text-white">M</span>
                </div>
                <h2 class="mt-2 text-center text-2xl font-extrabold text-merso-navy">Login Admin</h2>
                <p class="mt-1.5 text-center text-sm text-slate-500">Hanya akun dengan role admin yang dapat masuk ke dashboard.</p>

                @if (session('success'))
                    <div class="mt-6 rounded-2xl bg-merso-light px-4 py-3.5 text-sm font-semibold text-merso-navy" role="status">{{ session('success') }}</div>
                @endif
                @if ($errors->any())
                    <div class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3.5 text-sm text-red-700" role="alert">
                        <ul class="list-disc ps-5">
                            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.login') }}" class="mt-7 space-y-4">
                    @csrf
                    <div>
                        <label for="email" class="mb-1.5 block text-sm font-bold text-merso-navy">Email Admin</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="admin@merso.id"
                            class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                    </div>
                    <div>
                        <label for="password" class="mb-1.5 block text-sm font-bold text-merso-navy">Password</label>
                        <input id="password" name="password" type="password" required autocomplete="current-password" placeholder="••••••••"
                            class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                    </div>
                    <label class="inline-flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-slate-300 accent-[#1951FC]" @checked(old('remember'))>
                        Ingat saya di perangkat ini
                    </label>
                    <button type="submit" class="w-full rounded-full bg-merso-navy px-6 py-3.5 text-sm font-bold text-white shadow-lg shadow-merso-navy/25 transition hover:bg-merso-primary">Masuk ke Dashboard</button>
                </form>

                <p class="mt-6 text-center text-sm text-slate-500">
                    <a href="{{ route('home') }}" class="font-semibold text-merso-primary transition hover:text-merso-navy">← Kembali ke Beranda Toko</a>
                </p>
            </div>
        </section>
    </main>
</body>
</html>
