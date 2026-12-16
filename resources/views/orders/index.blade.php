@extends('layouts.app')

@section('title', 'Riwayat Pesanan — MERSO Al-Ma\'soem Bandung')

@section('content')
    <section class="glass-secondary">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-12">
            <nav class="text-sm text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('account') }}" class="transition hover:text-merso-primary">Akun Saya</a>
                <span class="mx-1.5 text-slate-300">/</span>
                <span class="font-semibold text-merso-navy" aria-current="page">Riwayat Pesanan</span>
            </nav>

            <p class="mt-5 text-xs font-extrabold uppercase tracking-[0.2em] text-merso-primary">Akun Saya</p>
            <h1 class="mt-2 text-3xl font-extrabold text-merso-navy sm:text-4xl">Riwayat Pesanan</h1>

            @if (session('success'))
                <div class="mt-6 flex items-center gap-3 rounded-2xl bg-merso-light px-5 py-4 text-sm font-semibold text-merso-navy" role="status">
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center btn-glass-primary rounded-full text-xs font-bold text-white">✓</span>
                    {{ session('success') }}
                </div>
            @endif

            @if ($orders->isEmpty())
                <div class="mt-10 rounded-[32px] border border-dashed border-merso-primary/40 bg-merso-light/40 px-6 py-16 text-center">
                    <span class="mx-auto flex h-20 w-20 items-center justify-center rounded-full glass-secondary text-merso-primary shadow-sm">
                        <x-icon name="bag" class="h-10 w-10" />
                    </span>
                    <h2 class="mt-6 text-2xl font-extrabold text-merso-navy">Belum ada pesanan</h2>
                    <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-500">
                        Pesanan yang kamu buat akan muncul di sini lengkap dengan status pembayaran dan pengirimannya.
                    </p>
                    <a href="{{ route('products.index') }}" class="mt-7 inline-flex items-center gap-2 btn-glass-primary rounded-full px-6 py-3 text-sm font-bold text-white shadow-lg shadow-merso-primary/25 transition hover:bg-merso-navy">
                        Mulai Belanja
                        <x-icon name="arrow" class="h-4 w-4" />
                    </a>
                </div>
            @else
                <div class="mt-8 space-y-4">
                    @foreach ($orders as $order)
                        <a href="{{ route('orders.show', $order->order_number) }}" class="block rounded-[28px] border border-sky-200/70 glass-secondary p-6 shadow-[0_2px_16px_rgba(3,25,91,0.05)] transition duration-300 hover:-translate-y-0.5 hover:border-merso-primary/40 hover:shadow-[0_16px_32px_rgba(25,81,252,0.14)]">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p class="font-extrabold text-merso-navy">{{ $order->order_number }}</p>
                                    <p class="mt-0.5 text-sm text-slate-500">{{ $order->created_at->format('d M Y · H:i') }} WIB</p>
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    <span class="rounded-full bg-merso-accent px-3 py-1 text-xs font-extrabold text-merso-navy">{{ $order->order_status_label }}</span>
                                    <span class="rounded-full bg-merso-light px-3 py-1 text-xs font-bold text-merso-navy">{{ $order->payment_status_label }}</span>
                                </div>
                            </div>

                            <p class="mt-4 line-clamp-2 text-sm text-slate-600">
                                {{ $order->items->pluck('product_name')->implode(', ') }}
                            </p>

                            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-dashed border-sky-200/70 pt-4">
                                <p class="text-sm text-slate-500">
                                    {{ $order->items->sum('quantity') }} produk
                                    @if ($order->shipping_method_display_name) · {{ $order->shipping_method_display_name }} @endif
                                    @if ($order->payment_method_display_name) · {{ $order->payment_method_display_name }} @endif
                                </p>
                                <p class="font-extrabold text-merso-navy">{{ $order->formatted_total_amount }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>

                <div class="mt-8">
                    {{ $orders->links() }}
                </div>
            @endif
        </div>
    </section>
@endsection
