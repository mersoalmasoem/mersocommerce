@props(['paymentMethod', 'types'])

@php
    $inputClass = 'w-full rounded-2xl glass-input px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15';
    $labelClass = 'mb-1.5 block text-sm font-bold text-merso-navy';
    $currentType = old('type', $paymentMethod->effective_type);
@endphp

<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label for="payment-name" class="{{ $labelClass }}">Nama Metode <span class="text-red-600">*</span></label>
        <input id="payment-name" name="name" type="text" value="{{ old('name', $paymentMethod->name) }}" required placeholder="Mis. Transfer BCA MERSO" class="{{ $inputClass }}">
    </div>
    <div>
        <label for="payment-code" class="{{ $labelClass }}">Kode Unik <span class="text-red-600">*</span></label>
        <input id="payment-code" name="code" type="text" value="{{ old('code', $paymentMethod->code) }}" required placeholder="mis. transfer_bca" class="{{ $inputClass }}">
        <p class="mt-1 text-xs text-slate-600">Huruf kecil, angka, garis bawah, atau tanda hubung.</p>
        @if ($paymentMethod->exists && ($paymentMethod->orders_count ?? 0) > 0)
            <p class="mt-1 text-xs font-semibold text-merso-navy">Metode ini sudah dipakai {{ $paymentMethod->orders_count }} pesanan — kode tidak dapat diubah.</p>
        @endif
    </div>

    <div>
        <label for="payment-type" class="{{ $labelClass }}">Jenis Pembayaran <span class="text-red-600">*</span></label>
        <select id="payment-type" name="type" required class="{{ $inputClass }}">
            @foreach ($types as $value => $label)
                <option value="{{ $value }}" @selected($currentType === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="payment-sort-order" class="{{ $labelClass }}">Urutan Tampil</label>
        <input id="payment-sort-order" name="sort_order" type="number" min="0" step="1" value="{{ old('sort_order', $paymentMethod->sort_order ?? 0) }}" class="{{ $inputClass }}">
        <p class="mt-1 text-xs text-slate-600">Semakin kecil, semakin dahulu tampil di checkout.</p>
    </div>

    {{-- Field transfer bank --}}
    <div data-payment-fields="bank_transfer">
        <label for="payment-bank-name" class="{{ $labelClass }}">Nama Bank</label>
        <input id="payment-bank-name" name="bank_name" type="text" value="{{ old('bank_name', $paymentMethod->bank_name) }}" placeholder="Mis. BCA, BRI, Mandiri" class="{{ $inputClass }}">
    </div>

    {{-- Field akun: dipakai transfer bank dan e-wallet dengan label berbeda --}}
    <div data-payment-fields="bank_transfer e_wallet">
        <label for="payment-account-number" class="{{ $labelClass }}"><span data-account-number-label data-bank-label="Nomor Rekening" data-ewallet-label="Nomor E-Wallet">Nomor Rekening</span></label>
        <input id="payment-account-number" name="account_number" type="text" value="{{ old('account_number', $paymentMethod->account_number) }}" placeholder="Nomor tujuan transfer / akun" class="{{ $inputClass }}">
    </div>
    <div data-payment-fields="bank_transfer e_wallet">
        <label for="payment-account-name" class="{{ $labelClass }}"><span data-account-name-label data-bank-label="Nama Pemilik Rekening" data-ewallet-label="Nama Pemilik Akun">Nama Pemilik Rekening</span></label>
        <input id="payment-account-name" name="account_name" type="text" value="{{ old('account_name', $paymentMethod->account_name) }}" placeholder="Atas nama pemilik" class="{{ $inputClass }}">
    </div>

    {{-- Field QRIS --}}
    <div class="sm:col-span-2" data-payment-fields="qris">
        <label for="payment-qris-image" class="{{ $labelClass }}">Gambar QRIS</label>
        @if ($paymentMethod->exists && $paymentMethod->qris_image_url)
            <div class="mb-3 flex items-center gap-4 rounded-2xl border border-sky-200/70 bg-merso-light/40 p-3">
                <img src="{{ $paymentMethod->qris_image_url }}" alt="QRIS saat ini {{ $paymentMethod->name }}" class="h-24 w-24 rounded-xl object-contain">
                <p class="text-sm text-slate-500">Gambar QRIS saat ini. Mengunggah gambar baru akan menggantinya setelah tersimpan.</p>
            </div>
        @endif
        <input id="payment-qris-image" name="qris_image" type="file" accept="image/jpeg,image/png,image/webp" class="w-full rounded-2xl border border-dashed border-slate-300 bg-merso-light/40 px-4 py-4 text-sm outline-none transition focus:border-merso-primary focus:ring-4 focus:ring-merso-primary/15">
        <p class="mt-1 text-xs text-slate-600">Format JPG, PNG, atau WebP. Ukuran maksimal 10 MB.</p>
    </div>

    <p class="text-xs font-semibold text-slate-600 sm:col-span-2" data-payment-fields="cod other">
        Untuk COD dan metode lainnya, lengkapi instruksi pembayaran di bawah ini sebelum mengaktifkan.
    </p>

    <div class="sm:col-span-2">
        <label for="payment-description" class="{{ $labelClass }}">Deskripsi</label>
        <textarea id="payment-description" name="description" rows="3" placeholder="Deskripsi singkat metode (opsional)…" class="{{ $inputClass }}">{{ old('description', $paymentMethod->description) }}</textarea>
    </div>
    <div class="sm:col-span-2">
        <label for="payment-instructions" class="{{ $labelClass }}">Instruksi Pembayaran</label>
        <textarea id="payment-instructions" name="instructions" rows="8" placeholder="Langkah pembayaran yang dilihat pelanggan…" class="{{ $inputClass }}">{{ old('instructions', $paymentMethod->instructions) }}</textarea>
        <p class="mt-1 text-xs text-slate-600">Tulis satu langkah per baris: <code>1. …</code> untuk daftar bernomor, <code>- …</code> untuk butir penting, dan <code>Penting:</code> sebagai judul bagian.</p>
        @if ($paymentMethod->exists && $paymentMethod->instructions)
            <div class="mt-3 rounded-2xl border border-sky-200/70 bg-merso-light/40 p-4">
                <p class="mb-2 text-xs font-extrabold uppercase tracking-[0.14em] text-merso-primary">Pratinjau tampilan</p>
                <x-payment-instructions :instructions="$paymentMethod->instructions" />
            </div>
        @endif
    </div>

    <label class="inline-flex items-center gap-2 text-sm font-semibold text-merso-dark sm:col-span-2">
        <input type="checkbox" name="is_active" value="1" class="h-4 w-4 rounded border-slate-300 accent-[#1951FC]" @checked(old('is_active', $paymentMethod->exists ? $paymentMethod->is_active : true))>
        Metode aktif (hanya dapat disimpan aktif bila konfigurasi sesuai jenisnya lengkap)
    </label>
</div>
