@extends('layouts.app')

@section('title', 'Edit Alamat — MERSO Al-Ma\'soem Bandung')

@section('content')
    <section class="bg-gradient-to-br from-merso-light via-white to-white">
        <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:px-8">
            <nav class="text-sm text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('account') }}" class="transition hover:text-merso-primary">Akun Saya</a>
                <span class="mx-1.5 text-slate-300">/</span>
                <span class="font-semibold text-merso-navy" aria-current="page">Edit Alamat</span>
            </nav>

            <h1 class="mt-4 text-3xl font-extrabold text-merso-navy">Edit Alamat Pengiriman</h1>

            @if ($errors->any())
                <div class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-700" role="alert">
                    <ul class="list-disc ps-5">
                        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('account.addresses.update', $address) }}" class="mt-7 grid gap-4 rounded-[28px] border border-sky-200/70 glass-secondary p-6 shadow-[0_8px_30px_rgba(3,25,91,0.07)] sm:grid-cols-2 sm:p-8">
                @csrf
                @method('PUT')
                <div>
                    <label for="recipient_name" class="mb-1.5 block text-sm font-bold text-merso-navy">Nama Penerima</label>
                    <input id="recipient_name" name="recipient_name" type="text" value="{{ old('recipient_name', $address->recipient_name) }}" required autocomplete="name"
                        class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                </div>
                <div>
                    <label for="phone" class="mb-1.5 block text-sm font-bold text-merso-navy">Nomor Telepon</label>
                    <input id="phone" name="phone" type="tel" value="{{ old('phone', $address->phone) }}" required autocomplete="tel"
                        class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                </div>
                <div>
                    <label for="province" class="mb-1.5 block text-sm font-bold text-merso-navy">Provinsi</label>
                    <input id="province" name="province" type="text" value="{{ old('province', $address->province) }}" required autocomplete="address-level1"
                        class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                </div>
                <div>
                    <label for="city" class="mb-1.5 block text-sm font-bold text-merso-navy">Kota / Kabupaten</label>
                    <input id="city" name="city" type="text" value="{{ old('city', $address->city) }}" required autocomplete="address-level2"
                        class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                </div>
                <div>
                    <label for="district" class="mb-1.5 block text-sm font-bold text-merso-navy">Kecamatan</label>
                    <input id="district" name="district" type="text" value="{{ old('district', $address->district) }}" required autocomplete="address-level3"
                        class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                </div>
                <div>
                    <label for="village" class="mb-1.5 block text-sm font-bold text-merso-navy">Kelurahan / Desa</label>
                    <input id="village" name="village" type="text" value="{{ old('village', $address->village) }}" required autocomplete="address-level4"
                        class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                </div>
                <div>
                    <label for="postal_code" class="mb-1.5 block text-sm font-bold text-merso-navy">Kode Pos <span class="font-medium text-slate-400">(opsional)</span></label>
                    <input id="postal_code" name="postal_code" type="text" value="{{ old('postal_code', $address->postal_code) }}" autocomplete="postal-code"
                        class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">
                </div>
                <div class="sm:col-span-2">
                    <label for="address_line" class="mb-1.5 block text-sm font-bold text-merso-navy">Alamat Lengkap</label>
                    <textarea id="address_line" name="address_line" rows="3" required autocomplete="street-address"
                        class="w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">{{ old('address_line', $address->address_line) }}</textarea>
                </div>
                <label class="inline-flex items-center gap-2 text-sm font-semibold text-merso-dark sm:col-span-2">
                    <input type="checkbox" name="is_primary" value="1" class="h-4 w-4 rounded border-slate-300 accent-[#1951FC]" @checked(old('is_primary', $address->is_primary))>
                    Tandai sebagai alamat utama
                </label>
                <div class="flex flex-wrap gap-3 sm:col-span-2">
                    <button type="submit" class="btn-glass-primary rounded-full px-6 py-3 text-sm font-bold text-white shadow-lg shadow-merso-primary/25 transition hover:bg-merso-navy">Simpan Perubahan</button>
                    <a href="{{ route('account') }}#addresses" class="inline-flex items-center rounded-full border border-sky-200/70 px-6 py-3 text-sm font-bold text-merso-dark transition hover:bg-merso-light">Batal</a>
                </div>
            </form>
        </div>
    </section>
@endsection
