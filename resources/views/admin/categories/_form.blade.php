@props(['category'])

@php
    $inputClass = 'w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15';
    $labelClass = 'mb-1.5 block text-sm font-bold text-merso-navy';
@endphp

<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label for="product-name" class="{{ $labelClass }}">Nama Kategori <span class="text-red-600">*</span></label>
        <input id="product-name" name="name" type="text" value="{{ old('name', $category->name) }}" required placeholder="Mis. Apparel" class="{{ $inputClass }}">
    </div>
    <div>
        <label for="product-slug" class="{{ $labelClass }}">Slug</label>
        <input id="product-slug" name="slug" type="text" value="{{ old('slug', $category->slug) }}" placeholder="otomatis dari nama kategori" class="{{ $inputClass }}">
        <p class="mt-1 text-xs text-slate-400">Huruf kecil, angka, dan tanda hubung. Kosongkan untuk dibuat otomatis.</p>
    </div>
    <div class="sm:col-span-2">
        <label for="category-description" class="{{ $labelClass }}">Deskripsi</label>
        <textarea id="category-description" name="description" rows="4" placeholder="Deskripsikan kategori ini (opsional)…" class="{{ $inputClass }}">{{ old('description', $category->description) }}</textarea>
    </div>
    <div class="sm:col-span-2">
        <label for="category-image" class="{{ $labelClass }}">Gambar Kategori</label>
        @if ($category->exists && $category->image_url)
            <div class="mb-3 flex items-center gap-4 rounded-2xl border border-sky-200/70 bg-merso-light/40 p-3">
                <img src="{{ $category->image_url }}" alt="Gambar saat ini {{ $category->name }}" class="h-20 w-24 rounded-xl object-cover">
                <p class="text-sm text-slate-500">Gambar saat ini. Mengunggah gambar baru akan menggantinya setelah tersimpan.</p>
            </div>
        @endif
        <input id="category-image" name="image" type="file" accept="image/jpeg,image/png,image/webp" class="w-full rounded-2xl border border-dashed border-slate-300 bg-merso-light/40 px-4 py-4 text-sm outline-none transition focus:border-merso-primary focus:ring-4 focus:ring-merso-primary/15">
        <p class="mt-1 text-xs text-slate-400">Format JPG, PNG, atau WebP. Ukuran maksimal 10 MB. Disimpan dengan Laravel Storage (disk public).</p>
    </div>
    <label class="inline-flex items-center gap-2 text-sm font-semibold text-merso-dark sm:col-span-2">
        <input type="checkbox" name="is_active" value="1" class="h-4 w-4 rounded border-slate-300 accent-[#1951FC]" @checked(old('is_active', $category->exists ? $category->is_active : true))>
        Kategori aktif (dapat dipilih pada form produk dan tampil di toko)
    </label>
</div>
