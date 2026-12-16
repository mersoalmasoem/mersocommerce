@extends('layouts.admin')

@section('title', 'Pesanan '.$order->order_number.' — Admin MERSO')
@section('page-title', 'Detail Pesanan')

@php
    $orderStatusColors = [
        'pending' => 'bg-merso-accent text-merso-navy',
        'processing' => 'bg-merso-light text-merso-navy',
        'shipped' => 'bg-merso-navy text-white',
        'completed' => 'bg-merso-primary text-white',
        'cancelled' => 'bg-red-100 text-red-700',
    ];
    $paymentStatusColors = [
        'pending' => 'bg-merso-accent text-merso-navy',
        'paid' => 'bg-merso-primary text-white',
        'failed' => 'bg-red-100 text-red-700',
        'refunded' => 'bg-slate-200 text-slate-600',
    ];
    $allowedNext = $order->allowedNextOrderStatuses();
    $inputClass = 'w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15';
@endphp

@section('content')
    <nav class="text-sm text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('admin.orders.index') }}" class="transition hover:text-merso-primary">Kelola Pesanan</a>
        <span class="mx-1.5 text-slate-300">/</span>
        <span class="font-semibold text-merso-navy" aria-current="page">{{ $order->order_number }}</span>
    </nav>

    <div class="mt-5 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-merso-navy sm:text-3xl">{{ $order->order_number }}</h1>
            <p class="mt-1 text-sm text-slate-500">Dibuat {{ $order->created_at->format('d M Y · H:i') }} WIB</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <span class="rounded-full px-3.5 py-1.5 text-sm font-extrabold {{ $orderStatusColors[$order->order_status] ?? 'bg-slate-100 text-slate-600' }}">{{ $order->order_status_label }}</span>
            <span class="rounded-full px-3.5 py-1.5 text-sm font-extrabold {{ $paymentStatusColors[$order->payment_status] ?? 'bg-slate-100 text-slate-600' }}">{{ $order->payment_status_label }}</span>
        </div>
    </div>

    @if ($errors->any())
        <div class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-700" role="alert">
            <ul class="list-disc ps-5">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="mt-8 grid gap-6 lg:grid-cols-[1fr_380px] lg:items-start">
        <div class="space-y-6">
            {{-- Item snapshot --}}
            <section class="rounded-[28px] border border-sky-200/70 glass-secondary p-6 shadow-[0_8px_30px_rgba(3,25,91,0.07)] sm:p-8" aria-labelledby="admin-order-items-title">
                <h2 id="admin-order-items-title" class="text-lg font-extrabold text-merso-navy">Item Pesanan (Snapshot)</h2>
                <ul class="mt-5 divide-y divide-dashed divide-sky-200/70">
                    @foreach ($order->items as $item)
                        <li class="flex items-start justify-between gap-4 py-4 first:pt-0 last:pb-0">
                            <div>
                                <p class="font-bold text-merso-navy">{{ $item->product_name }}</p>
                                <p class="mt-0.5 text-sm text-slate-500">
                                    SKU: {{ $item->product_sku }}
                                    @if ($item->variant_description) · {{ $item->variant_description }} @endif
                                </p>
                                <p class="mt-0.5 text-sm text-slate-400">{{ $item->quantity }} × {{ $item->formatted_unit_price }}</p>
                            </div>
                            <p class="shrink-0 font-extrabold text-merso-navy">{{ $item->formatted_subtotal }}</p>
                        </li>
                    @endforeach
                </ul>
                <dl class="mt-6 space-y-2.5 border-t border-dashed border-sky-200/70 pt-5 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Subtotal</dt><dd class="font-bold text-merso-dark">{{ $order->formatted_subtotal }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Ongkir</dt><dd class="font-bold text-merso-dark">{{ $order->formatted_shipping_cost }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Diskon</dt><dd class="font-bold text-merso-dark">-{{ $order->formatted_discount_amount }}</dd></div>
                    <div class="flex justify-between border-t border-dashed border-sky-200/70 pt-3"><dt class="font-bold text-merso-navy">Total</dt><dd class="text-lg font-extrabold text-merso-navy">{{ $order->formatted_total_amount }}</dd></div>
                </dl>
            </section>

            {{-- Verifikasi pembayaran --}}
            <section class="rounded-[28px] border border-sky-200/70 glass-secondary p-6 shadow-[0_8px_30px_rgba(3,25,91,0.07)] sm:p-8" aria-labelledby="verify-payment-title">
                <h2 id="verify-payment-title" class="text-lg font-extrabold text-merso-navy">Verifikasi Pembayaran</h2>

                <div class="mt-4 rounded-2xl bg-merso-light/60 px-5 py-4 text-sm text-slate-600">
                    <p>Bukti pembayaran: <strong class="text-merso-navy">fitur upload bukti pembayaran pelanggan belum tersedia</strong> pada sistem saat ini, sehingga admin memverifikasi berdasarkan konfirmasi pembayaran manual di luar sistem (mutasi bank/QRIS/COD) sebelum menandai lunas.</p>
                </div>

                @if ($order->payment_status === 'paid')
                    <dl class="mt-4 space-y-1.5 text-sm">
                        <div class="flex gap-2"><dt class="font-bold text-merso-navy">Diverifikasi pada:</dt><dd class="text-slate-600">{{ $order->payment_verified_at?->format('d M Y · H:i') }} WIB</dd></div>
                        <div class="flex gap-2"><dt class="font-bold text-merso-navy">Diverifikasi oleh:</dt><dd class="text-slate-600">{{ $order->paymentVerifiedBy?->name ?? '—' }} ({{ $order->paymentVerifiedBy?->role_label ?? '' }})</dd></div>
                    </dl>
                @elseif ($order->payment_status === 'refunded')
                    <p class="mt-4 text-sm font-semibold text-slate-600">Pembayaran ditandai dikembalikan karena pesanan dibatalkan setelah lunas. Pengembalian dana dilakukan di luar sistem.</p>
                @elseif ($order->payment_rejection_reason)
                    <div class="mt-4 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-700">
                        <p class="font-bold">Alasan penolakan pembayaran terakhir:</p>
                        <p class="mt-1">{{ $order->payment_rejection_reason }}</p>
                    </div>
                @endif

                @if (in_array($order->payment_status, ['pending', 'failed'], true) && $order->order_status !== 'cancelled')
                    <div class="mt-5 grid gap-5 sm:grid-cols-2">
                        <form method="POST" action="{{ route('admin.orders.verify-payment', $order) }}" onsubmit="return confirm('Tandai pembayaran pesanan ini sebagai LUNAS? Status pesanan akan langsung berpindah ke Sedang Diproses.');">
                            @csrf
                            <button type="submit" class="w-full btn-glass-primary rounded-full px-5 py-3 text-sm font-bold text-white shadow-lg shadow-merso-primary/25 transition hover:bg-merso-navy">Verifikasi: Tandai Lunas</button>
                            <p class="mt-2 text-center text-xs text-slate-400">Total pesanan tidak berubah.</p>
                        </form>
                        <form method="POST" action="{{ route('admin.orders.reject-payment', $order) }}">
                            @csrf
                            <label for="rejection-reason" class="mb-1.5 block text-sm font-bold text-merso-navy">Alasan Penolakan <span class="text-red-600">*</span></label>
                            <textarea id="rejection-reason" name="reason" rows="2" required minlength="5" maxlength="500" placeholder="Alasan wajib dicatat…" class="{{ $inputClass }}">{{ old('reason') }}</textarea>
                            <button type="submit" class="mt-3 w-full rounded-full border border-red-300 px-5 py-3 text-sm font-bold text-red-600 transition hover:bg-red-50">Tolak Pembayaran</button>
                        </form>
                    </div>
                @endif
            </section>

            {{-- Riwayat status --}}
            <section class="rounded-[28px] border border-sky-200/70 glass-secondary p-6 shadow-[0_8px_30px_rgba(3,25,91,0.07)] sm:p-8" aria-labelledby="order-history-title">
                <h2 id="order-history-title" class="text-lg font-extrabold text-merso-navy">Riwayat Status</h2>
                <ol class="relative mt-6 space-y-5 border-s-2 border-merso-light ps-6">
                    <li>
                        <span class="absolute -start-[7px] mt-1.5 h-3 w-3 rounded-full bg-gradient-to-br from-merso-royal to-merso-electric ring-4 ring-white"></span>
                        <p class="font-bold text-merso-navy">Pesanan dibuat</p>
                        <p class="text-sm text-slate-500">{{ $order->created_at->format('d M Y · H:i') }} WIB · oleh pelanggan</p>
                    </li>
                    @foreach ($order->statusHistories as $history)
                        <li>
                            <span class="absolute -start-[7px] mt-1.5 h-3 w-3 rounded-full {{ $history->status_type === 'payment' ? 'bg-merso-accent' : 'bg-merso-navy' }} ring-4 ring-white"></span>
                            <p class="font-bold text-merso-navy">
                                {{ $history->status_type === 'payment' ? 'Pembayaran' : 'Status Pesanan' }}:
                                {{ $history->label }}
                                @if ($history->old_status)
                                    <span class="font-medium text-slate-400">({{ \Illuminate\Support\Str::headline($history->old_status) }} → {{ $history->label }})</span>
                                @endif
                            </p>
                            <p class="text-sm text-slate-500">
                                {{ $history->created_at->format('d M Y · H:i') }} WIB
                                @if ($history->changer) · oleh {{ $history->changer->name }} ({{ $history->changer->role_label }}) @endif
                            </p>
                            @if ($history->note)
                                <p class="mt-0.5 text-sm text-slate-600">{{ $history->note }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>

        <div class="space-y-6">
            {{-- Pelanggan & alamat snapshot --}}
            <section class="rounded-[28px] border border-sky-200/70 glass-secondary p-6 shadow-[0_8px_30px_rgba(3,25,91,0.07)]" aria-labelledby="admin-customer-title">
                <h2 id="admin-customer-title" class="text-base font-extrabold text-merso-navy">Pelanggan & Alamat Penerima</h2>
                <dl class="mt-4 space-y-2.5 text-sm">
                    <div><dt class="font-bold text-slate-400">Nama Akun</dt><dd class="text-slate-700">{{ $order->user?->name ?? '—' }}</dd></div>
                    <div><dt class="font-bold text-slate-400">Email</dt><dd class="text-slate-700">{{ $order->user?->email ?? '—' }}</dd></div>
                    <div><dt class="font-bold text-slate-400">Penerima</dt><dd class="text-slate-700">{{ $order->recipient_name }} · {{ $order->recipient_phone }}</dd></div>
                </dl>
                <address class="mt-4 border-t border-dashed border-sky-200/70 pt-4 text-sm not-italic leading-relaxed text-slate-600">
                    {{ $order->shipping_address }}<br>
                    Kel./Desa {{ $order->village }}, Kec. {{ $order->district }}<br>
                    {{ $order->city }}, {{ $order->province }}@if ($order->postal_code) {{ $order->postal_code }} @endif
                </address>
                @if ($order->notes)
                    <p class="mt-4 border-t border-dashed border-sky-200/70 pt-4 text-sm text-slate-600"><strong class="text-merso-navy">Catatan pelanggan:</strong> {{ $order->notes }}</p>
                @endif
            </section>

            {{-- Status & aksi --}}
            <section class="rounded-[28px] border border-sky-200/70 glass-secondary p-6 shadow-[0_8px_30px_rgba(3,25,91,0.07)]" aria-labelledby="admin-order-status-title">
                <h2 id="admin-order-status-title" class="text-base font-extrabold text-merso-navy">Status & Tindakan</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex items-center justify-between"><dt class="font-bold text-slate-400">Status Pesanan</dt><dd><span class="rounded-full px-2.5 py-1 text-xs font-extrabold {{ $orderStatusColors[$order->order_status] ?? 'bg-slate-100 text-slate-600' }}">{{ $order->order_status_label }}</span></dd></div>
                    <div class="flex items-center justify-between"><dt class="font-bold text-slate-400">Pembayaran</dt><dd><span class="rounded-full px-2.5 py-1 text-xs font-extrabold {{ $paymentStatusColors[$order->payment_status] ?? 'bg-slate-100 text-slate-600' }}">{{ $order->payment_status_label }}</span></dd></div>
                    <div><dt class="font-bold text-slate-400">Pengiriman</dt><dd class="mt-0.5 text-slate-700">{{ $order->shipping_method_display_name ?? '—' }}<span class="block text-xs text-slate-400">{{ $order->shipping_estimated_delivery_display ?? '' }}</span></dd></div>
                    <div><dt class="font-bold text-slate-400">Pembayaran via</dt><dd class="mt-0.5 text-slate-700">{{ $order->payment_method_display_name ?? '—' }}</dd></div>
                    @if ($order->courier_name || $order->tracking_number)
                        <div><dt class="font-bold text-slate-400">Kurir / Resi</dt><dd class="mt-0.5 font-semibold text-slate-700">{{ $order->courier_name }} · {{ $order->tracking_number }}<span class="block text-xs font-normal text-slate-400">Dikirim {{ $order->shipped_at?->format('d M Y · H:i') }} WIB</span></dd></div>
                    @endif
                    @if ($order->cancellation_reason)
                        <div><dt class="font-bold text-slate-400">Alasan Pembatalan</dt><dd class="mt-0.5 text-slate-700">{{ $order->cancellation_reason }}<span class="block text-xs text-slate-400">Dibatalkan {{ $order->cancelled_at?->format('d M Y · H:i') }} WIB @if ($order->stock_restored_at) · stok sudah dikembalikan @endif</span></dd></div>
                    @endif
                </dl>

                <div class="mt-6 space-y-5 border-t border-dashed border-sky-200/70 pt-5">
                    @if (in_array('processing', $allowedNext, true) && $order->payment_status === 'paid')
                        <form method="POST" action="{{ route('admin.orders.update-status', $order) }}">
                            @csrf
                            <input type="hidden" name="order_status" value="processing">
                            <button type="submit" class="w-full btn-glass-primary rounded-full px-5 py-3 text-sm font-bold text-white shadow-lg shadow-merso-primary/25 transition hover:bg-merso-navy">Mulai Proses Pesanan</button>
                        </form>
                    @endif

                    @if (in_array('shipped', $allowedNext, true))
                        <form method="POST" action="{{ route('admin.orders.update-status', $order) }}" class="space-y-3" onsubmit="return confirm('Tandai pesanan sebagai dikirim dengan kurir dan nomor resi ini?');">
                            @csrf
                            <input type="hidden" name="order_status" value="shipped">
                            <div>
                                <label for="courier_name" class="mb-1.5 block text-sm font-bold text-merso-navy">Nama Kurir <span class="text-red-600">*</span></label>
                                <input id="courier_name" name="courier_name" type="text" value="{{ old('courier_name') }}" required placeholder="Mis. JNE REG" class="{{ $inputClass }}">
                            </div>
                            <div>
                                <label for="tracking_number" class="mb-1.5 block text-sm font-bold text-merso-navy">Nomor Resi <span class="text-red-600">*</span></label>
                                <input id="tracking_number" name="tracking_number" type="text" value="{{ old('tracking_number') }}" required placeholder="Nomor resi pengiriman" class="{{ $inputClass }}">
                            </div>
                            <button type="submit" class="w-full rounded-full bg-merso-navy px-5 py-3 text-sm font-bold text-white shadow-lg shadow-merso-navy/25 transition hover:bg-merso-primary">Tandai Dikirim</button>
                        </form>
                    @endif

                    @if (in_array('completed', $allowedNext, true))
                        <form method="POST" action="{{ route('admin.orders.update-status', $order) }}" onsubmit="return confirm('Tandai pesanan ini sebagai Selesai?');">
                            @csrf
                            <input type="hidden" name="order_status" value="completed">
                            <button type="submit" class="w-full btn-glass-primary rounded-full px-5 py-3 text-sm font-bold text-white shadow-lg shadow-merso-primary/25 transition hover:bg-merso-navy">Tandai Selesai</button>
                        </form>
                    @endif

                    @if (in_array('cancelled', $allowedNext, true))
                        <form method="POST" action="{{ route('admin.orders.update-status', $order) }}" onsubmit="return confirm('Batalkan pesanan ini? Stok produk/varian akan dikembalikan.');">
                            @csrf
                            <input type="hidden" name="order_status" value="cancelled">
                            <label for="cancel-reason" class="mb-1.5 block text-sm font-bold text-red-700">Alasan Pembatalan <span class="text-red-600">*</span></label>
                            <textarea id="cancel-reason" name="reason" rows="2" required minlength="5" maxlength="500" placeholder="Alasan wajib dicatat…" class="{{ $inputClass }}">{{ old('reason') }}</textarea>
                            <button type="submit" class="mt-3 w-full rounded-full border border-red-300 px-5 py-3 text-sm font-bold text-red-600 transition hover:bg-red-50">Batalkan Pesanan</button>
                            <p class="mt-2 text-center text-xs text-slate-400">Stok dikembalikan sekali pada pembatalan. Dana yang sudah lunas ditandai kembali (refund) dan diselesaikan di luar sistem.</p>
                        </form>
                    @endif

                    @if ($allowedNext === [])
                        <p class="rounded-2xl bg-merso-light/60 px-4 py-3.5 text-center text-sm font-semibold text-merso-navy">Pesanan berada pada status akhir dan tidak dapat diubah lagi.</p>
                    @endif
                </div>
            </section>
        </div>
    </div>
@endsection
