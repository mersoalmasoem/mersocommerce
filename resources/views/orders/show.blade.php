@extends('layouts.app')

@section('title', 'Pesanan '.$order->order_number.' — MERSO Al-Ma\'soem Bandung')

@section('content')
    <section class="glass-secondary">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-12">
            <nav class="text-sm text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('orders.index') }}" class="transition hover:text-merso-primary">Riwayat Pesanan</a>
                <span class="mx-1.5 text-slate-300">/</span>
                <span class="font-semibold text-merso-navy" aria-current="page">{{ $order->order_number }}</span>
            </nav>

            @if (session('success'))
                <div class="mt-6 flex items-center gap-3 rounded-2xl bg-merso-light px-5 py-4 text-sm font-semibold text-merso-navy" role="status">
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center btn-glass-primary rounded-full text-xs font-bold text-white">✓</span>
                    {{ session('success') }}
                </div>
            @endif

            <div class="mt-6 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-xs font-extrabold uppercase tracking-[0.2em] text-merso-primary">Detail Pesanan</p>
                    <h1 class="mt-2 text-3xl font-extrabold text-merso-navy">{{ $order->order_number }}</h1>
                    <p class="mt-1 text-sm text-slate-500">Dibuat pada {{ $order->created_at->format('d M Y · H:i') }} WIB</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <span class="rounded-full bg-merso-accent px-4 py-1.5 text-sm font-extrabold text-merso-navy">{{ $order->order_status_label }}</span>
                    <span class="rounded-full bg-merso-light px-4 py-1.5 text-sm font-bold text-merso-navy">{{ $order->payment_status_label }}</span>
                </div>
            </div>

            <div class="mt-9 grid gap-6 lg:grid-cols-[1fr_380px] lg:items-start">
                <div class="space-y-6">
                    {{-- Item pesanan --}}
                    <section class="rounded-[28px] border border-sky-200/70 glass-secondary p-6 shadow-[0_8px_30px_rgba(3,25,91,0.07)] sm:p-8" aria-labelledby="order-items-title">
                        <h2 id="order-items-title" class="text-lg font-extrabold text-merso-navy">Item yang Dipesan</h2>
                        <ul class="mt-5 divide-y divide-dashed divide-sky-200/70">
                            @foreach ($order->items as $item)
                                <li class="flex items-start justify-between gap-4 py-4 first:pt-0 last:pb-0">
                                    <div>
                                        <p class="font-bold text-merso-navy">{{ $item->product_name }}</p>
                                        <p class="mt-0.5 text-sm text-slate-500">
                                            SKU: {{ $item->product_sku }}
                                            @if ($item->variant_description) · {{ $item->variant_description }} @endif
                                        </p>
                                        <p class="mt-0.5 text-sm text-slate-600">{{ $item->quantity }} × {{ $item->formatted_unit_price }}</p>
                                    </div>
                                    <p class="shrink-0 font-extrabold text-merso-navy">{{ $item->formatted_subtotal }}</p>
                                </li>
                            @endforeach
                        </ul>
                    </section>

                    {{-- Cara pembayaran (snapshot pesanan didahulukan, fallback relasi metode untuk data lama) --}}
                    @php
                        $paymentName = $order->payment_method_display_name;
                        $bankName = $order->bank_name ?? $order->paymentMethod?->bank_name;
                        $accountName = $order->payment_account_name ?? $order->paymentMethod?->account_name;
                        $accountNumber = $order->payment_account_number ?? $order->paymentMethod?->account_number;
                        $paymentInstructions = $order->payment_instructions ?? $order->paymentMethod?->instructions;
                        $qrisUrl = $order->qris_image_url ?? $order->paymentMethod?->qris_image_url;
                    @endphp
                    @if ($paymentName)
                        <section class="rounded-[28px] border border-merso-primary/30 bg-merso-light/50 p-6 sm:p-8" aria-labelledby="order-payment-title">
                            <h2 id="order-payment-title" class="text-lg font-extrabold text-merso-navy">Pembayaran — {{ $paymentName }}</h2>
                            @unless ($accountNumber || $accountName || $paymentInstructions || $qrisUrl || ($order->paymentMethod?->is_configured ?? false))
                                <span class="mt-3 inline-flex rounded-full bg-merso-accent px-3 py-1 text-[11px] font-extrabold uppercase tracking-wide text-merso-navy">Belum Dikonfigurasi</span>
                            @endunless
                            @if ($bankName || $accountNumber || $accountName)
                                <dl class="mt-4 space-y-1.5 text-sm">
                                    @if ($bankName)
                                        <div class="flex gap-2"><dt class="font-bold text-merso-navy">Bank:</dt><dd class="text-slate-600">{{ $bankName }}</dd></div>
                                    @endif
                                    @if ($accountName)
                                        <div class="flex gap-2"><dt class="font-bold text-merso-navy">Atas Nama:</dt><dd class="text-slate-600">{{ $accountName }}</dd></div>
                                    @endif
                                    @if ($accountNumber)
                                        <div class="flex gap-2"><dt class="font-bold text-merso-navy">Nomor:</dt><dd class="font-bold tracking-wide text-merso-navy">{{ $accountNumber }}</dd></div>
                                    @endif
                                </dl>
                            @endif
                            @if ($qrisUrl)
                                <div class="mt-4">
                                    <img src="{{ $qrisUrl }}" alt="Kode QRIS pembayaran pesanan {{ $order->order_number }}" class="max-h-64 rounded-2xl border border-sky-200/70 glass-secondary object-contain p-2">
                                    <p class="mt-2 text-xs font-semibold text-slate-500">Pindai kode QRIS untuk membayar pesanan ini.</p>
                                </div>
                            @endif
                            @if ($paymentInstructions)
                                <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-slate-600">{{ $paymentInstructions }}</p>
                            @endif
                        </section>
                    @endif

                    @if ($order->notes)
                        <section class="rounded-[28px] border border-sky-200/70 glass-secondary p-6 sm:p-8" aria-labelledby="order-notes-title">
                            <h2 id="order-notes-title" class="text-lg font-extrabold text-merso-navy">Catatan Pesanan</h2>
                            <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-slate-600">{{ $order->notes }}</p>
                        </section>
                    @endif
                </div>

                <div class="space-y-6">
                    {{-- Alamat snapshot --}}
                    <section class="rounded-[28px] border border-sky-200/70 glass-secondary p-6 shadow-[0_8px_30px_rgba(3,25,91,0.07)]" aria-labelledby="order-address-title">
                        <h2 id="order-address-title" class="text-base font-extrabold text-merso-navy">Alamat Pengiriman</h2>
                        <address class="mt-3 text-sm not-italic leading-relaxed text-slate-600">
                            <span class="font-bold text-merso-navy">{{ $order->recipient_name }}</span> · {{ $order->recipient_phone }}<br>
                            {{ $order->shipping_address }}<br>
                            Kel./Desa {{ $order->village }}, Kec. {{ $order->district }}<br>
                            {{ $order->city }}, {{ $order->province }}@if ($order->postal_code) {{ $order->postal_code }} @endif
                        </address>
                    </section>

                    {{-- Pengiriman & pembayaran --}}
                    <section class="rounded-[28px] border border-sky-200/70 glass-secondary p-6 shadow-[0_8px_30px_rgba(3,25,91,0.07)]" aria-labelledby="order-shipping-title">
                        <h2 id="order-shipping-title" class="text-base font-extrabold text-merso-navy">Pengiriman & Pembayaran</h2>
                        <dl class="mt-4 space-y-3 text-sm">
                            <div>
                                <dt class="font-bold text-slate-600">Metode Pengiriman</dt>
                                <dd class="mt-0.5 text-slate-700">
                                    {{ $order->shipping_method_display_name ?? '—' }}
                                    @if ($order->shipping_estimated_delivery_display)
                                        <span class="block text-xs text-slate-600">{{ $order->shipping_estimated_delivery_display }}</span>
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="font-bold text-slate-600">Metode Pembayaran</dt>
                                <dd class="mt-0.5 text-slate-700">{{ $order->payment_method_display_name ?? '—' }}</dd>
                            </div>
                            @if ($order->courier_name || $order->tracking_number)
                                <div>
                                    <dt class="font-bold text-slate-600">Kurir / Nomor Resi</dt>
                                    <dd class="mt-0.5 font-semibold text-slate-700">{{ $order->courier_name }} · {{ $order->tracking_number }}
                                        @if ($order->shipped_at)<span class="block text-xs font-normal text-slate-600">Dikirim {{ $order->shipped_at->format('d M Y · H:i') }} WIB</span>@endif
                                    </dd>
                                </div>
                            @endif
                            @if ($order->order_status === 'cancelled' && $order->cancellation_reason)
                                <div>
                                    <dt class="font-bold text-slate-600">Keterangan Pembatalan</dt>
                                    <dd class="mt-0.5 text-slate-700">{{ $order->cancellation_reason }}</dd>
                                </div>
                            @endif
                            <div class="flex items-center justify-between">
                                <dt class="font-bold text-slate-600">Status Pesanan</dt>
                                <dd><span class="rounded-full bg-merso-accent px-2.5 py-1 text-xs font-extrabold text-merso-navy">{{ $order->order_status_label }}</span></dd>
                            </div>
                            <div class="flex items-center justify-between">
                                <dt class="font-bold text-slate-600">Status Pembayaran</dt>
                                <dd><span class="rounded-full bg-merso-light px-2.5 py-1 text-xs font-bold text-merso-navy">{{ $order->payment_status_label }}</span></dd>
                            </div>
                        </dl>
                    </section>

                    {{-- Total --}}
                    <section class="rounded-[28px] border border-sky-200/70 glass-secondary p-6 shadow-[0_8px_30px_rgba(3,25,91,0.07)]" aria-labelledby="order-total-title">
                        <h2 id="order-total-title" class="text-base font-extrabold text-merso-navy">Ringkasan Pembayaran</h2>
                        <dl class="mt-4 space-y-3 text-sm">
                            <div class="flex items-center justify-between">
                                <dt class="text-slate-500">Subtotal</dt>
                                <dd class="font-bold text-merso-dark">{{ $order->formatted_subtotal }}</dd>
                            </div>
                            <div class="flex items-center justify-between">
                                <dt class="text-slate-500">Ongkir</dt>
                                <dd class="font-bold text-merso-dark">{{ $order->formatted_shipping_cost }}</dd>
                            </div>
                            <div class="flex items-center justify-between">
                                <dt class="text-slate-500">Diskon</dt>
                                <dd class="font-bold text-merso-dark">-{{ $order->formatted_discount_amount }}</dd>
                            </div>
                            <div class="flex items-center justify-between border-t border-dashed border-sky-200/70 pt-3">
                                <dt class="font-bold text-merso-navy">Total</dt>
                                <dd class="text-xl font-extrabold text-merso-navy">{{ $order->formatted_total_amount }}</dd>
                            </div>
                        </dl>
                    </section>

                    <a href="{{ route('products.index') }}" class="flex w-full items-center justify-center rounded-full border border-merso-primary/40 px-6 py-3.5 text-sm font-bold text-merso-primary transition hover:bg-merso-light hover:text-merso-navy">
                        Lanjut Belanja
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection
