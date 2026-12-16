@extends('layouts.app')

@section('title', 'Daftar Akun — MERSO Al-Ma\'soem Bandung')

@section('content')
    <section class="bg-gradient-to-br from-merso-light via-white to-merso-light">
        <div class="mx-auto max-w-md px-4 py-14 sm:px-6">
            <div class="rounded-[28px] border border-sky-200/70 glass-secondary p-7 shadow-[0_16px_40px_rgba(3,25,91,0.12)] sm:p-9">
                <div class="text-center">
                    <span class="mx-auto flex h-14 w-14 items-center justify-center btn-glass-primary rounded-2xl text-xl font-extrabold text-white shadow-lg shadow-merso-primary/25">M</span>
                    <h1 class="mt-5 text-2xl font-extrabold text-merso-navy">Buat Akun MERSO</h1>
                    <p class="mt-1.5 text-sm text-slate-500">Daftar sekali untuk belanja merchandise resmi Al-Ma'soem dengan lebih mudah.</p>
                </div>

                @if ($errors->any())
                    <div class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3.5 text-sm text-red-700" role="alert">
                        <ul class="list-disc ps-5">
                            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('register') }}" class="mt-7 space-y-4">
                    @csrf
                    <div>
                        <label for="name" class="mb-1.5 block text-sm font-bold text-merso-navy">Nama Lengkap</label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus autocomplete="name" placeholder="Nama kamu"
                            class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                    </div>
                    <div>
                        <label for="email" class="mb-1.5 block text-sm font-bold text-merso-navy">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" placeholder="nama@email.com"
                            class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                    </div>
                    <div>
                        <label for="phone" class="mb-1.5 block text-sm font-bold text-merso-navy">Nomor Telepon <span class="font-medium text-slate-400">(opsional)</span></label>
                        <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel" placeholder="08xxxxxxxxxx"
                            class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="password" class="mb-1.5 block text-sm font-bold text-merso-navy">Password</label>
                            <input id="password" name="password" type="password" required autocomplete="new-password" placeholder="Minimal 8 karakter"
                                class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                        </div>
                        <div>
                            <label for="password_confirmation" class="mb-1.5 block text-sm font-bold text-merso-navy">Konfirmasi Password</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" placeholder="Ulangi password"
                                class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                        </div>
                    </div>
                    <button type="submit" class="w-full btn-glass-primary rounded-full px-6 py-3.5 text-sm font-bold text-white shadow-lg shadow-merso-primary/25 transition hover:bg-merso-navy">Daftar</button>
                </form>

                <p class="mt-6 text-center text-sm text-slate-500">
                    Sudah punya akun?
                    <a href="{{ route('login') }}" class="font-bold text-merso-primary transition hover:text-merso-navy">Masuk di sini</a>
                </p>
            </div>
        </div>
    </section>
@endsection
