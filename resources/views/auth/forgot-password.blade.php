@extends('layouts.app')

@section('title', 'Lupa Password — MERSO Al-Ma\'soem Bandung')

@section('content')
    <section class="bg-gradient-to-br from-merso-light via-white to-merso-light">
        <div class="mx-auto max-w-md px-4 py-14 sm:px-6">
            <div class="rounded-[28px] border border-sky-200/70 glass-secondary p-7 shadow-[0_16px_40px_rgba(3,25,91,0.12)] sm:p-9">
                <div class="text-center">
                    <span class="mx-auto flex h-14 w-14 items-center justify-center btn-glass-primary rounded-2xl text-xl font-extrabold text-white shadow-lg shadow-merso-primary/25">M</span>
                    <h1 class="mt-5 text-2xl font-extrabold text-merso-navy">Lupa Password?</h1>
                    <p class="mt-1.5 text-sm text-slate-500">Masukkan email akunmu dan kami akan mengirimkan tautan untuk membuat password baru.</p>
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

                <form method="POST" action="{{ route('password.email') }}" class="mt-7 space-y-4">
                    @csrf
                    <div>
                        <label for="email" class="mb-1.5 block text-sm font-bold text-merso-navy">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="nama@email.com"
                            class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                    </div>
                    <button type="submit" class="w-full btn-glass-primary rounded-full px-6 py-3.5 text-sm font-bold text-white shadow-lg shadow-merso-primary/25 transition hover:bg-merso-navy">Kirim Tautan Reset</button>
                </form>

                <p class="mt-6 text-center text-sm text-slate-500">
                    Ingat password-mu?
                    <a href="{{ route('login') }}" class="font-bold text-merso-primary transition hover:text-merso-navy">Kembali masuk</a>
                </p>
            </div>
        </div>
    </section>
@endsection
