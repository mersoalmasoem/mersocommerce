@extends('layouts.app')

@section('title', 'Akun Saya — MERSO Al-Ma\'soem Bandung')

@section('content')
    <section class="bg-gradient-to-br from-merso-light via-white to-white">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            {{-- Kepala akun --}}
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <span class="flex h-16 w-16 items-center justify-center btn-glass-primary rounded-full text-2xl font-extrabold text-white shadow-lg shadow-merso-primary/25">
                        {{ Str::upper(Str::substr($user->name, 0, 1)) }}
                    </span>
                    <div>
                        <p class="text-xs font-extrabold uppercase tracking-[0.2em] text-merso-primary">Akun Pelanggan</p>
                        <h1 class="mt-1 text-2xl font-extrabold text-merso-navy sm:text-3xl">{{ $user->name }}</h1>
                        <p class="text-sm text-slate-500">{{ $user->email }}{{ $user->phone ? ' · '.$user->phone : '' }}</p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('orders.index') }}" class="btn-glass-primary rounded-full px-5 py-2.5 text-sm font-bold text-white shadow-lg shadow-merso-primary/25 transition hover:bg-merso-navy">Riwayat Pesanan</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-full border border-red-200 px-5 py-2.5 text-sm font-bold text-red-600 transition hover:bg-red-50">Keluar</button>
                    </form>
                </div>
            </div>

            @if (session('success'))
                <div class="mt-7 flex items-center gap-3 rounded-2xl bg-merso-light px-5 py-4 text-sm font-semibold text-merso-navy" role="status">
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center btn-glass-primary rounded-full text-xs font-bold text-white">✓</span>
                    {{ session('success') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="mt-7 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-700" role="alert">
                    <ul class="list-disc ps-5">
                        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            <div class="mt-9 grid gap-6 lg:grid-cols-2 lg:items-start">
                {{-- Profil --}}
                <div class="space-y-6">
                    <section class="rounded-[28px] border border-sky-200/70 glass-secondary p-6 shadow-[0_8px_30px_rgba(3,25,91,0.07)] sm:p-8" aria-labelledby="profile-title">
                        <h2 id="profile-title" class="text-xl font-extrabold text-merso-navy">Informasi Profil</h2>
                        <form method="POST" action="{{ route('account.profile.update') }}" class="mt-6 space-y-4">
                            @csrf
                            @method('PUT')
                            <div>
                                <label for="name" class="mb-1.5 block text-sm font-bold text-merso-navy">Nama Lengkap</label>
                                <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required autocomplete="name"
                                    class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                            </div>
                            <div>
                                <label for="email" class="mb-1.5 block text-sm font-bold text-merso-navy">Email</label>
                                <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="email"
                                    class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                            </div>
                            <div>
                                <label for="phone" class="mb-1.5 block text-sm font-bold text-merso-navy">Nomor Telepon</label>
                                <input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" autocomplete="tel" placeholder="08xxxxxxxxxx"
                                    class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                            </div>
                            <button type="submit" class="btn-glass-primary rounded-full px-6 py-3 text-sm font-bold text-white shadow-lg shadow-merso-primary/25 transition hover:bg-merso-navy">Simpan Profil</button>
                        </form>
                    </section>

                    <section class="rounded-[28px] border border-sky-200/70 glass-secondary p-6 shadow-[0_8px_30px_rgba(3,25,91,0.07)] sm:p-8" aria-labelledby="password-title">
                        <h2 id="password-title" class="text-xl font-extrabold text-merso-navy">Ubah Password</h2>
                        <form method="POST" action="{{ route('account.password.update') }}" class="mt-6 space-y-4">
                            @csrf
                            @method('PUT')
                            <div>
                                <label for="current_password" class="mb-1.5 block text-sm font-bold text-merso-navy">Password Saat Ini</label>
                                <input id="current_password" name="current_password" type="password" required autocomplete="current-password"
                                    class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                            </div>
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="password" class="mb-1.5 block text-sm font-bold text-merso-navy">Password Baru</label>
                                    <input id="password" name="password" type="password" required autocomplete="new-password" placeholder="Minimal 8 karakter"
                                        class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                                </div>
                                <div>
                                    <label for="password_confirmation" class="mb-1.5 block text-sm font-bold text-merso-navy">Konfirmasi Password Baru</label>
                                    <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" placeholder="Ulangi password baru"
                                        class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                                </div>
                            </div>
                            <button type="submit" class="rounded-full bg-merso-navy px-6 py-3 text-sm font-bold text-white shadow-lg shadow-merso-navy/25 transition hover:bg-merso-primary">Ubah Password</button>
                        </form>
                    </section>
                </div>

                {{-- Alamat pengiriman --}}
                <section id="addresses" class="scroll-mt-40 rounded-[28px] border border-sky-200/70 glass-secondary p-6 shadow-[0_8px_30px_rgba(3,25,91,0.07)] sm:p-8" aria-labelledby="addresses-title">
                    <h2 id="addresses-title" class="text-xl font-extrabold text-merso-navy">Alamat Pengiriman</h2>
                    <p class="mt-1.5 text-sm text-slate-500">Kamu dapat menyimpan beberapa alamat. Hanya satu alamat yang menjadi alamat utama.</p>

                    @if ($addresses->isEmpty())
                        <div class="mt-6 rounded-2xl border border-dashed border-merso-primary/40 bg-merso-light/40 px-5 py-8 text-center text-sm text-slate-500">
                            Belum ada alamat pengiriman. Tambahkan alamat pertamamu melalui formulir di bawah.
                        </div>
                    @else
                        <ul class="mt-6 space-y-4">
                            @foreach ($addresses as $address)
                                <li class="rounded-2xl border {{ $address->is_primary ? 'border-merso-primary/50 bg-merso-light/50' : 'border-sky-200/70 glass-secondary' }} p-5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="font-extrabold text-merso-navy">{{ $address->recipient_name }}</p>
                                        <span class="text-sm text-slate-500">· {{ $address->phone }}</span>
                                        @if ($address->is_primary)
                                            <span class="rounded-full bg-merso-accent px-2.5 py-1 text-[11px] font-extrabold text-merso-navy">Alamat Utama</span>
                                        @endif
                                    </div>
                                    <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $address->full_address }}</p>
                                    <div class="mt-4 flex flex-wrap items-center gap-2">
                                        <a href="{{ route('account.addresses.edit', $address) }}" class="rounded-full border border-merso-primary/40 px-4 py-2 text-xs font-bold text-merso-primary transition hover:bg-merso-light">Edit</a>
                                        @unless ($address->is_primary)
                                            <form method="POST" action="{{ route('account.addresses.primary', $address) }}">
                                                @csrf
                                                <button type="submit" class="rounded-full border border-sky-200/70 px-4 py-2 text-xs font-bold text-merso-dark transition hover:bg-merso-light">Jadikan Utama</button>
                                            </form>
                                        @endunless
                                        <form method="POST" action="{{ route('account.addresses.destroy', $address) }}" onsubmit="return confirm('Hapus alamat ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-full border border-red-200 px-4 py-2 text-xs font-bold text-red-600 transition hover:bg-red-50">Hapus</button>
                                        </form>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    <h3 class="mt-8 text-base font-extrabold text-merso-navy">Tambah Alamat Baru</h3>
                    <form method="POST" action="{{ route('account.addresses.store') }}" class="mt-4 grid gap-4 sm:grid-cols-2">
                        @csrf
                        <div>
                            <label for="recipient_name" class="mb-1.5 block text-sm font-bold text-merso-navy">Nama Penerima</label>
                            <input id="recipient_name" name="recipient_name" type="text" value="{{ old('recipient_name') }}" required autocomplete="name"
                                class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                        </div>
                        <div>
                            <label for="address-phone" class="mb-1.5 block text-sm font-bold text-merso-navy">Nomor Telepon</label>
                            <input id="address-phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" required autocomplete="tel" placeholder="08xxxxxxxxxx"
                                class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                        </div>
                        <div>
                            <label for="province" class="mb-1.5 block text-sm font-bold text-merso-navy">Provinsi</label>
                            <input id="province" name="province" type="text" value="{{ old('province') }}" required autocomplete="address-level1" placeholder="Jawa Barat"
                                class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                        </div>
                        <div>
                            <label for="city" class="mb-1.5 block text-sm font-bold text-merso-navy">Kota / Kabupaten</label>
                            <input id="city" name="city" type="text" value="{{ old('city') }}" required autocomplete="address-level2" placeholder="Bandung"
                                class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                        </div>
                        <div>
                            <label for="district" class="mb-1.5 block text-sm font-bold text-merso-navy">Kecamatan</label>
                            <input id="district" name="district" type="text" value="{{ old('district') }}" required autocomplete="address-level3"
                                class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                        </div>
                        <div>
                            <label for="village" class="mb-1.5 block text-sm font-bold text-merso-navy">Kelurahan / Desa</label>
                            <input id="village" name="village" type="text" value="{{ old('village') }}" required autocomplete="address-level4"
                                class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                        </div>
                        <div>
                            <label for="postal_code" class="mb-1.5 block text-sm font-bold text-merso-navy">Kode Pos <span class="font-medium text-slate-400">(opsional)</span></label>
                            <input id="postal_code" name="postal_code" type="text" value="{{ old('postal_code') }}" autocomplete="postal-code" placeholder="40115"
                                class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="address_line" class="mb-1.5 block text-sm font-bold text-merso-navy">Alamat Lengkap</label>
                            <textarea id="address_line" name="address_line" rows="3" required autocomplete="street-address" placeholder="Nama jalan, nomor rumah / gedung, RT/RW, patokan"
                                class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">{{ old('address_line') }}</textarea>
                        </div>
                        <label class="inline-flex items-center gap-2 text-sm font-semibold text-merso-dark sm:col-span-2">
                            <input type="checkbox" name="is_primary" value="1" class="h-4 w-4 rounded border-slate-300 accent-[#1951FC]" @checked(old('is_primary'))>
                            Tandai sebagai alamat utama
                        </label>
                        <div class="sm:col-span-2">
                            <button type="submit" class="btn-glass-primary rounded-full px-6 py-3 text-sm font-bold text-white shadow-lg shadow-merso-primary/25 transition hover:bg-merso-navy">Tambah Alamat</button>
                        </div>
                    </form>
                </section>
            </div>
        </div>
    </section>
@endsection
