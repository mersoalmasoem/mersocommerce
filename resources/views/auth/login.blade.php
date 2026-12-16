@extends('layouts.app')

@section('title', 'Masuk — MERSO Al-Ma\'soem Bandung')

@section('content')
    <section class="bg-gradient-to-br from-merso-light via-white to-merso-light">
        <div class="mx-auto max-w-md px-4 py-14 sm:px-6">
            <div class="rounded-[28px] border border-sky-200/70 glass-secondary p-7 shadow-[0_16px_40px_rgba(3,25,91,0.12)] sm:p-9">
                <div class="text-center">
                    <span class="mx-auto flex h-14 w-14 items-center justify-center btn-glass-primary rounded-2xl text-xl font-extrabold text-white shadow-lg shadow-merso-primary/25">M</span>
                    <h1 class="mt-5 text-2xl font-extrabold text-merso-navy">Selamat Datang Kembali</h1>
                    <p class="mt-1.5 text-sm text-slate-500">Masuk ke akun MERSO untuk melanjutkan belanja merchandise Al-Ma'soem.</p>
                </div>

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

                <form method="POST" action="{{ route('login') }}" class="mt-7 space-y-4">
                    @csrf
                    <div>
                        <label for="email" class="mb-1.5 block text-sm font-bold text-merso-navy">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="nama@email.com"
                            class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                    </div>
                    <div>
                        <label for="password" class="mb-1.5 block text-sm font-bold text-merso-navy">Password</label>
                        <input id="password" name="password" type="password" required autocomplete="current-password" placeholder="••••••••"
                            class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                    </div>
                    <div class="flex items-center justify-between text-sm">
                        <label class="inline-flex items-center gap-2 text-slate-600">
                            <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-slate-300 accent-[#1951FC]" @checked(old('remember'))>
                            Ingat saya
                        </label>
                        <a href="{{ route('password.request') }}" class="font-semibold text-merso-primary transition hover:text-merso-navy">Lupa password?</a>
                    </div>
                    <button type="submit" class="w-full btn-glass-primary rounded-full px-6 py-3.5 text-sm font-bold text-white shadow-lg shadow-merso-primary/25 transition hover:bg-merso-navy">Masuk</button>
                </form>

                <p class="mt-6 text-center text-sm text-slate-500">
                    Belum punya akun?
                    <a href="{{ route('register') }}" class="font-bold text-merso-primary transition hover:text-merso-navy">Daftar sekarang</a>
                </p>
            </div>
        </div>
    </section>
@endsection
