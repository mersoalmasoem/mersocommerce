@props(['shippingMethod'])

@php
    $inputClass = 'w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15';
    $labelClass = 'mb-1.5 block text-sm font-bold text-merso-navy';
@endphp

<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label for="shipping-name" class="{{ $labelClass }}">Nama Metode <span class="text-red-600">*</span></label>
        <input id="shipping-name" name="name" type="text" value="{{ old('name', $shippingMethod->name) }}" required placeholder="Mis. JNE REG Bandung" class="{{ $inputClass }}">
    </div>
    <div>
        <label for="shipping-code" class="{{ $labelClass }}">Kode Unik <span class="text-red-600">*</span></label>
        <input id="shipping-code" name="code" type="text" value="{{ old('code', $shippingMethod->code) }}" required placeholder="mis. jne_reg" class="{{ $inputClass }}">
        <p class="mt-1 text-xs text-slate-400">Huruf kecil, angka, garis bawah, atau tanda hubung.</p>
        @if ($shippingMethod->exists && ($shippingMethod->orders_count ?? 0) > 0)
            <p class="mt-1 text-xs font-semibold text-merso-navy">Metode ini sudah dipakai {{ $shippingMethod->orders_count }} pesanan — kode tidak dapat diubah.</p>
        @endif
    </div>
    <div>
        <label for="shipping-courier" class="{{ $labelClass }}">Nama Kurir</label>
        <input id="shipping-courier" name="courier_name" type="text" value="{{ old('courier_name', $shippingMethod->courier_name) }}" placeholder="Mis. JNE, SiCepat, GoSend" class="{{ $inputClass }}">
    </div>
    <div>
        <label for="shipping-service" class="{{ $labelClass }}">Nama Layanan</label>
        <input id="shipping-service" name="service_name" type="text" value="{{ old('service_name', $shippingMethod->service_name) }}" placeholder="Mis. REG, YES, Same Day" class="{{ $inputClass }}">
    </div>
    <div>
        <label for="shipping-cost" class="{{ $labelClass }}">Tarif Pengiriman (Rp) <span class="text-red-600">*</span></label>
        <input id="shipping-cost" name="cost" type="number" min="0" step="1" value="{{ old('cost', $shippingMethod->exists ? (int) $shippingMethod->cost : '') }}" required placeholder="0 untuk gratis / ambil di toko" class="{{ $inputClass }}">
    </div>
    <div>
        <label for="shipping-estimated" class="{{ $labelClass }}">Estimasi Pengiriman</label>
        <input id="shipping-estimated" name="estimated_delivery" type="text" value="{{ old('estimated_delivery', $shippingMethod->estimated_delivery) }}" placeholder="Mis. 1-2 hari kerja" class="{{ $inputClass }}">
    </div>
    <div class="sm:col-span-2">
        <label for="shipping-description" class="{{ $labelClass }}">Deskripsi</label>
        <textarea id="shipping-description" name="description" rows="3" placeholder="Deskripsi singkat metode (opsional)…" class="{{ $inputClass }}">{{ old('description', $shippingMethod->description) }}</textarea>
    </div>
    <div>
        <label for="shipping-sort-order" class="{{ $labelClass }}">Urutan Tampil</label>
        <input id="shipping-sort-order" name="sort_order" type="number" min="0" step="1" value="{{ old('sort_order', $shippingMethod->sort_order ?? 0) }}" class="{{ $inputClass }}">
        <p class="mt-1 text-xs text-slate-400">Semakin kecil, semakin dahulu tampil di checkout.</p>
    </div>
    <label class="inline-flex items-end gap-2 pb-2 text-sm font-semibold text-merso-dark">
        <input type="checkbox" name="is_active" value="1" class="h-4 w-4 rounded border-slate-300 accent-[#1951FC]" @checked(old('is_active', $shippingMethod->exists ? $shippingMethod->is_active : true))>
        Metode aktif (dapat dipilih pelanggan saat checkout)
    </label>
</div>
