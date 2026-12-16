@extends('layouts.app')

@section('title', 'Checkout — MERSO Al-Ma\'soem Bandung')

@section('content')
    <section class="glass-secondary">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-12">
            <nav class="text-sm text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="transition hover:text-merso-primary">Beranda</a>
                <span class="mx-1.5 text-slate-300">/</span>
                <a href="{{ route('cart.index') }}" class="transition hover:text-merso-primary">Keranjang</a>
                <span class="mx-1.5 text-slate-300">/</span>
                <span class="font-semibold text-merso-navy" aria-current="page">Checkout</span>
            </nav>

            <p class="mt-5 text-xs font-extrabold uppercase tracking-[0.2em] text-merso-primary">Hampir Selesai</p>
            <h1 class="mt-2 text-3xl font-extrabold text-merso-navy sm:text-4xl">Checkout</h1>

            @if ($errors->any())
                <div class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-700" role="alert">
                    <ul class="list-disc ps-5">
                        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            @if ($hasUnavailableItems)
                <div class="mt-6 rounded-2xl bg-merso-accent/60 px-5 py-4 text-sm font-semibold text-merso-navy" role="alert">
                    Ada item di keranjang yang tidak tersedia dan tidak dapat dipesan. Hapus item yang tidak tersedia dari
                    <a href="{{ route('cart.index') }}" class="underline underline-offset-2">keranjang</a> terlebih dahulu.
                </div>
            @endif

            <form method="POST" action="{{ route('checkout.store') }}" id="checkout-form" class="mt-8 grid gap-8 lg:grid-cols-[1fr_380px] lg:items-start">
                @csrf
                <div class="space-y-6">
                    {{-- Alamat pengiriman --}}
                    <section class="rounded-[28px] border border-sky-200/70 glass-secondary p-6 shadow-[0_8px_30px_rgba(3,25,91,0.07)] sm:p-8" aria-labelledby="checkout-address-title">
                        <h2 id="checkout-address-title" class="text-lg font-extrabold text-merso-navy">Alamat Pengiriman</h2>

                        @if ($addresses->isEmpty())
                            <div class="mt-5 rounded-2xl border border-dashed border-merso-primary/40 bg-merso-light/40 px-5 py-6 text-sm text-slate-600">
                                Kamu belum memiliki alamat pengiriman.
                                <a href="{{ route('account') }}#addresses" class="font-bold text-merso-primary underline underline-offset-2">Tambahkan alamat di halaman Akun</a>
                                terlebih dahulu, lalu kembali ke checkout.
                            </div>
                        @else
                            <div class="mt-5 grid gap-3 sm:grid-cols-2">
                                @foreach ($addresses as $address)
                                    <label class="cursor-pointer rounded-2xl border p-4 transition has-checked:border-merso-primary has-checked:bg-merso-light/60 has-checked:ring-4 has-checked:ring-merso-primary/15 {{ old('user_address_id', $addresses->firstWhere('is_primary', true)?->id ?? $addresses->first()->id) === $address->id ? 'border-merso-primary bg-merso-light/60 ring-4 ring-merso-primary/15' : 'border-sky-200/70 glass-secondary hover:border-merso-primary/50' }}">
                                        <input type="radio" name="user_address_id" value="{{ $address->id }}" class="sr-only" @checked(old('user_address_id', $addresses->firstWhere('is_primary', true)?->id ?? $addresses->first()->id) === $address->id)>
                                        <span class="flex flex-wrap items-center gap-2">
                                            <span class="font-extrabold text-merso-navy">{{ $address->recipient_name }}</span>
                                            @if ($address->is_primary)
                                                <span class="rounded-full bg-merso-accent px-2 py-0.5 text-[11px] font-extrabold text-merso-navy">Utama</span>
                                            @endif
                                        </span>
                                        <span class="mt-1 block text-sm text-slate-500">{{ $address->phone }}</span>
                                        <span class="mt-1 block text-sm leading-relaxed text-slate-600">{{ $address->full_address }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <a href="{{ route('account') }}#addresses" class="mt-4 inline-block text-sm font-semibold text-merso-primary transition hover:text-merso-navy">Kelola alamat →</a>
                        @endif
                    </section>

                    {{-- Metode pengiriman --}}
                    <section class="rounded-[28px] border border-sky-200/70 glass-secondary p-6 shadow-[0_8px_30px_rgba(3,25,91,0.07)] sm:p-8" aria-labelledby="checkout-shipping-title">
                        <h2 id="checkout-shipping-title" class="text-lg font-extrabold text-merso-navy">Metode Pengiriman</h2>
                        <p class="mt-1 text-xs text-slate-400">Tarif contoh untuk pengembangan — bukan tarif kurir resmi.</p>
                        <div class="mt-5 space-y-3">
                            @foreach ($shippingMethods as $method)
                                <label class="flex cursor-pointer items-start gap-3 rounded-2xl border p-4 transition has-checked:border-merso-primary has-checked:bg-merso-light/60 has-checked:ring-4 has-checked:ring-merso-primary/15 {{ $loop->first ? 'border-merso-primary bg-merso-light/60 ring-4 ring-merso-primary/15' : 'border-sky-200/70 hover:border-merso-primary/50' }}">
                                    <input type="radio" name="shipping_method_id" value="{{ $method->id }}" data-shipping-cost="{{ (int) $method->cost }}" class="mt-1 h-4 w-4 shrink-0 accent-[#1951FC]" @checked(old('shipping_method_id', $shippingMethods->first()?->id) === $method->id)>
                                    <span class="flex-1">
                                        <span class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="font-bold text-merso-navy">{{ $method->name }}</span>
                                            <span class="font-extrabold text-merso-primary">{{ $method->formatted_cost }}</span>
                                        </span>
                                        @if ($method->description)<span class="mt-1 block text-sm text-slate-500">{{ $method->description }}</span>@endif
                                        @if ($method->estimated_delivery)<span class="mt-0.5 block text-xs font-semibold text-slate-400">{{ $method->estimated_delivery }}</span>@endif
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </section>

                    {{-- Metode pembayaran --}}
                    <section class="rounded-[28px] border border-sky-200/70 glass-secondary p-6 shadow-[0_8px_30px_rgba(3,25,91,0.07)] sm:p-8" aria-labelledby="checkout-payment-title">
                        <h2 id="checkout-payment-title" class="text-lg font-extrabold text-merso-navy">Metode Pembayaran</h2>
                        <div class="mt-5 space-y-3">
                            @foreach ($paymentMethods as $method)
                                <label class="flex cursor-pointer items-start gap-3 rounded-2xl border p-4 transition has-checked:border-merso-primary has-checked:bg-merso-light/60 has-checked:ring-4 has-checked:ring-merso-primary/15 {{ $loop->first ? 'border-merso-primary bg-merso-light/60 ring-4 ring-merso-primary/15' : 'border-sky-200/70 hover:border-merso-primary/50' }}">
                                    <input type="radio" name="payment_method_id" value="{{ $method->id }}" class="mt-1 h-4 w-4 shrink-0 accent-[#1951FC]" @checked(old('payment_method_id', $paymentMethods->first()?->id) === $method->id)>
                                    <span class="flex-1">
                                        <span class="flex flex-wrap items-center gap-2">
                                            <span class="font-bold text-merso-navy">{{ $method->name }}</span>
                                            @unless ($method->is_configured)
                                                <span class="rounded-full bg-merso-accent px-2 py-0.5 text-[11px] font-extrabold text-merso-navy">Belum Dikonfigurasi</span>
                                            @endunless
                                        </span>
                                        @if ($method->bank_name)<span class="mt-1 block text-sm font-semibold text-slate-600">{{ $method->bank_name }}@if ($method->account_number) · {{ $method->account_number }} @endif</span>@endif
                                        @if ($method->qris_image_url)
                                            <img src="{{ $method->qris_image_url }}" alt="QRIS {{ $method->name }}" class="mt-2 h-28 w-28 rounded-xl border border-sky-200/70 glass-secondary object-contain p-1">
                                        @endif
                                        @if ($method->description)<span class="mt-1 block text-sm text-slate-500">{{ $method->description }}</span>@endif
                                        @if ($method->instructions)<span class="mt-1 block text-xs leading-relaxed text-slate-400">{{ $method->instructions }}</span>@endif
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </section>

                    {{-- Catatan --}}
                    <section class="rounded-[28px] border border-sky-200/70 glass-secondary p-6 shadow-[0_8px_30px_rgba(3,25,91,0.07)] sm:p-8" aria-labelledby="checkout-notes-title">
                        <label for="notes" id="checkout-notes-title" class="text-lg font-extrabold text-merso-navy">Catatan Pesanan <span class="text-sm font-medium text-slate-400">(opsional)</span></label>
                        <textarea id="notes" name="notes" rows="3" maxlength="500" placeholder="Catatan untuk penjual, misalnya permintaan kemasan atau jadwal pengambilan…"
                            class="mt-4 w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">{{ old('notes') }}</textarea>
                    </section>
                </div>

                {{-- Ringkasan --}}
                <aside id="checkout-summary" data-subtotal="{{ (int) $subtotal }}" class="rounded-[28px] border border-sky-200/70 glass-secondary p-6 shadow-[0_8px_30px_rgba(3,25,91,0.08)] lg:sticky lg:top-40" aria-labelledby="checkout-summary-title">
                    <h2 id="checkout-summary-title" class="text-lg font-extrabold text-merso-navy">Ringkasan Pesanan</h2>

                    <ul class="mt-5 space-y-4">
                        @foreach ($items as $item)
                            @php
                                $unitPrice = (int) ($item->variant?->price ?? $item->product->price);
                                $variantLabel = collect([$item->variant?->size ? 'Ukuran '.$item->variant->size : null, $item->variant?->color ? 'Warna '.$item->variant->color : null])->filter()->implode(' · ');
                            @endphp
                            <li class="flex items-start justify-between gap-3 text-sm">
                                <span>
                                    <span class="font-bold text-merso-navy">{{ $item->product->name }}</span>
                                    <span class="block text-xs text-slate-500">
                                        {{ $variant?->sku ?? $item->product->sku }} @if ($variantLabel) · {{ $variantLabel }} @endif
                                    </span>
                                    <span class="block text-xs text-slate-400">{{ $item->quantity }} × Rp{{ number_format($unitPrice, 0, ',', '.') }}</span>
                                </span>
                                <span class="shrink-0 font-bold text-merso-dark">Rp{{ number_format($unitPrice * $item->quantity, 0, ',', '.') }}</span>
                            </li>
                        @endforeach
                    </ul>

                    <dl class="mt-6 space-y-3 border-t border-dashed border-sky-200/70 pt-5 text-sm">
                        <div class="flex items-center justify-between">
                            <dt class="text-slate-500">Subtotal</dt>
                            <dd class="font-bold text-merso-dark">{{ $formattedSubtotal }}</dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-slate-500">Ongkir</dt>
                            <dd id="checkout-shipping-cost" class="font-bold text-merso-dark">—</dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-slate-500">Diskon</dt>
                            <dd class="font-bold text-merso-dark">Rp0</dd>
                        </div>
                        <div class="flex items-center justify-between border-t border-dashed border-sky-200/70 pt-4">
                            <dt class="font-bold text-merso-navy">Total</dt>
                            <dd id="checkout-total" class="text-xl font-extrabold text-merso-navy">—</dd>
                        </div>
                    </dl>

                    <button
                        type="submit"
                        id="checkout-submit-button"
                        @disabled($addresses->isEmpty() || $hasUnavailableItems || $items->isEmpty())
                        class="mt-6 flex w-full items-center justify-center gap-2 rounded-full px-6 py-3.5 text-sm font-bold text-white shadow-lg transition focus:outline-none focus:ring-4 focus:ring-merso-primary/25 {{ $addresses->isEmpty() || $hasUnavailableItems || $items->isEmpty() ? 'cursor-not-allowed bg-slate-300 shadow-none' : 'bg-merso-primary shadow-merso-primary/25 hover:bg-merso-navy' }}"
                    >
                        <span id="checkout-submit-label">Buat Pesanan</span>
                    </button>
                    <p class="mt-3 text-center text-xs leading-relaxed text-slate-400">
                        Harga dan ongkir dihitung ulang di server saat pesanan dibuat. Stok akan langsung dikurangi setelah pesanan berhasil.
                    </p>
                </aside>
            </form>
        </div>
    </section>
@endsection
