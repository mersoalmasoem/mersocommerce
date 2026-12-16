@props(['product', 'categories'])

@php
    $inputClass = 'w-full rounded-2xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15';
    $labelClass = 'mb-1.5 block text-sm font-bold text-merso-navy';
@endphp

<div class="grid gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label for="product-name" class="{{ $labelClass }}">Nama Produk <span class="text-red-600">*</span></label>
        <input id="product-name" name="name" type="text" value="{{ old('name', $product->name) }}" required placeholder="Mis. Kaos MERSO Signature" class="{{ $inputClass }}">
    </div>

    <div>
        <label for="product-sku" class="{{ $labelClass }}">SKU <span class="text-red-600">*</span></label>
        <input id="product-sku" name="sku" type="text" value="{{ old('sku', $product->sku) }}" required placeholder="MRS-APR-001" class="{{ $inputClass }}">
    </div>

    <div>
        <label for="product-slug" class="{{ $labelClass }}">Slug</label>
        <input id="product-slug" name="slug" type="text" value="{{ old('slug', $product->slug) }}" placeholder="otomatis dari nama produk" class="{{ $inputClass }}">
        <p class="mt-1 text-xs text-slate-400">Huruf kecil, angka, dan tanda hubung. Kosongkan untuk dibuat otomatis.</p>
    </div>

    <div>
        <label for="product-category" class="{{ $labelClass }}">Kategori <span class="text-red-600">*</span></label>
        <select id="product-category" name="category_id" required class="{{ $inputClass }}">
            <option value="">Pilih kategori…</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) old('category_id', $product->category_id) === (string) $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
    </div>

    @php $hasVariants = $product->exists && $product->variants()->exists(); @endphp
    <div>
        <label for="product-stock" class="{{ $labelClass }}">Stok <span class="text-red-600">*</span></label>
        <input id="product-stock" name="stock" type="number" min="0" step="1" value="{{ old('stock', $product->stock ?? 0) }}" required class="{{ $inputClass }}" @readonly($hasVariants)>
        @if ($hasVariants)
            <p class="mt-1 text-xs font-semibold text-merso-navy">Produk ini memiliki varian — stok utama tidak digunakan untuk penjualan dan tidak diubah dari form ini. Kelola stok melalui varian produk.</p>
        @endif
    </div>

    <div>
        <label for="product-stock-reason" class="{{ $labelClass }}">Alasan Perubahan Stok</label>
        <input id="product-stock-reason" name="stock_reason" type="text" maxlength="500" value="{{ old('stock_reason') }}" placeholder="Wajib diisi bila stok berubah" class="{{ $inputClass }}">
        <p class="mt-1 text-xs text-slate-400">Dicatat pada riwayat pergerakan stok. Maksimal 500 karakter.</p>
    </div>

    <div>
        <label for="product-price" class="{{ $labelClass }}">Harga (Rp) <span class="text-red-600">*</span></label>
        <input id="product-price" name="price" type="number" min="0" step="1" value="{{ old('price', $product->price) }}" required placeholder="89000" class="{{ $inputClass }}">
    </div>

    <div>
        <label for="product-compare-price" class="{{ $labelClass }}">Harga Coret / Diskon (Rp)</label>
        <input id="product-compare-price" name="compare_at_price" type="number" min="0" step="1" value="{{ old('compare_at_price', $product->compare_at_price) }}" placeholder="Kosongkan bila tidak ada diskon" class="{{ $inputClass }}">
        <p class="mt-1 text-xs text-slate-400">Harga normal sebelum diskon (harus lebih besar dari harga jual).</p>
    </div>

    <div class="sm:col-span-2">
        <label for="product-description" class="{{ $labelClass }}">Deskripsi</label>
        <textarea id="product-description" name="description" rows="5" placeholder="Deskripsikan produk…" class="{{ $inputClass }}">{{ old('description', $product->description) }}</textarea>
    </div>

    <div class="sm:col-span-2">
        <label for="product-image" class="{{ $labelClass }}">Foto Utama Produk</label>
        @if ($product->exists && $product->image_url)
            <div class="mb-3 flex items-center gap-4 rounded-2xl border border-sky-200/70 bg-merso-light/40 p-3">
                <img src="{{ $product->image_url }}" alt="Foto saat ini {{ $product->name }}" class="h-20 w-24 rounded-xl object-cover">
                <p class="text-sm text-slate-500">Foto saat ini. Mengunggah foto baru akan menggantinya setelah tersimpan.</p>
            </div>
        @endif
        <input id="product-image" name="image" type="file" accept="image/jpeg,image/png,image/webp" class="w-full rounded-2xl border border-dashed border-slate-300 bg-merso-light/40 px-4 py-4 text-sm outline-none transition focus:border-merso-primary focus:ring-4 focus:ring-merso-primary/15">
        <p class="mt-1 text-xs text-slate-400">Format JPG, PNG, atau WebP. Ukuran maksimal 10 MB. Disimpan dengan Laravel Storage (disk public).</p>
    </div>

    <label class="inline-flex items-center gap-2 text-sm font-semibold text-merso-dark">
        <input type="checkbox" name="is_active" value="1" class="h-4 w-4 rounded border-slate-300 accent-[#1951FC]" @checked(old('is_active', $product->exists ? $product->is_active : true))>
        Produk aktif (tampil di katalog pelanggan)
    </label>
    <label class="inline-flex items-center gap-2 text-sm font-semibold text-merso-dark">
        <input type="checkbox" name="is_featured" value="1" class="h-4 w-4 rounded border-slate-300 accent-[#1951FC]" @checked(old('is_featured', $product->is_featured))>
        Tandai sebagai produk unggulan
    </label>
</div>
