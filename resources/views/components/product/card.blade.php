@props(['product'])

@php
    $isModel = $product instanceof \App\Models\Product;

    $name = $isModel ? $product->name : ($product['name'] ?? 'Produk MERSO');
    $categoryName = $isModel ? ($product->category?->name ?? 'Kategori') : ($product['category'] ?? 'Kategori');
    $categorySlug = $isModel ? ($product->category?->slug ?? '') : '';
    $description = $isModel ? ($product->description ?? 'Produk resmi MERSO Merchandise & Souvenir Al-Ma\'soem Bandung.') : ($product['description'] ?? '');
    $price = (int) ($isModel ? $product->price : ($product['price'] ?? 0));
    $imageUrl = $isModel ? $product->image_url : null;
    $stock = $isModel ? $product->stock : null;
    $isFeatured = $isModel ? (bool) $product->is_featured : false;
    $badge = $isModel
        ? ($isFeatured ? 'Unggulan' : null)
        : ($product['badge'] ?? null);
    $originalPrice = $isModel
        ? (isset($product->discount_percentage) && $product->discount_percentage ? $product->compare_at_price : null)
        : ($product['originalPrice'] ?? null);
    $rating = $isModel ? null : ($product['rating'] ?? null);
    $sold = $isModel ? null : ($product['sold'] ?? null);

    $iconBySlug = [
        'apparel' => 'shirt',
        'tas-totebag' => 'bag',
        'tumbler-mug' => 'cup',
        'aksesoris' => 'tag',
        'souvenir' => 'gift',
        'stationery' => 'book',
    ];
    $icon = $isModel
        ? ($iconBySlug[$categorySlug] ?? 'bag')
        : ($product['icon'] ?? 'bag');

    $gradient = $isModel ? ['#E9F5FC', '#CFE9F7'] : ($product['gradient'] ?? ['#E9F5FC', '#CFE9F7']);
    $activeVariantCount = $isModel ? (int) ($product->active_variants_count ?? 0) : 0;
    // Produk yang memiliki varian apa pun (termasuk nonaktif) tidak memakai
    // stok utama: bila tak ada varian aktif, produk dianggap stok habis.
    $anyVariantCount = $isModel
        ? (isset($product->variants_count)
            ? (int) $product->variants_count
            : ($product->relationLoaded('variants') ? $product->variants->count() : (int) $product->variants()->exists()))
        : 0;
    $outOfStock = $isModel && ($anyVariantCount > 0 ? $activeVariantCount <= 0 : $product->stock <= 0);
    $detailUrl = $isModel ? route('products.show', $product->slug) : null;
    $variantCount = $activeVariantCount;
    $galleryImageUrl = $isModel && $product->relationLoaded('images') && $product->images->isNotEmpty()
        ? $product->images->first()->image_url
        : null;
    $imageUrl = $imageUrl ?: $galleryImageUrl;
@endphp

<article
    class="product-card group flex flex-col overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-[0_2px_16px_rgba(48,52,137,0.05)] transition duration-300 hover:-translate-y-1 hover:border-merso-primary/30 hover:shadow-[0_20px_40px_rgba(29,91,168,0.14)]"
    data-product-card
    data-name="{{ Str::lower($name.' '.$categoryName) }}"
    data-category="{{ $categoryName }}"
>
    {{-- Visual produk: foto asli bila ada, jika tidak placeholder bergaya --}}
    <div class="relative aspect-[4/3] overflow-hidden" style="background: linear-gradient(135deg, {{ $gradient[0] }}, {{ $gradient[1] }});">
        @if ($detailUrl)
            <a href="{{ $detailUrl }}" class="absolute inset-0 z-10" aria-label="Lihat detail {{ $name }}"></a>
        @endif
        @if ($imageUrl)
            <img src="{{ $imageUrl }}" alt="{{ $name }}" loading="lazy" class="h-full w-full object-cover">
        @else
            <span class="absolute -right-4 -top-6 select-none text-[100px] font-extrabold leading-none text-white/25" aria-hidden="true">{{ Str::upper(Str::substr($name, 0, 1)) }}</span>
            <div class="absolute inset-0 flex items-center justify-center">
                <span class="flex h-24 w-24 items-center justify-center rounded-[28px] bg-white/90 text-merso-primary shadow-xl shadow-merso-navy/10 transition duration-300 group-hover:scale-110">
                    <x-icon :name="$icon" class="h-12 w-12" />
                </span>
            </div>
        @endif

        @if ($badge)
            <span class="absolute left-3 top-3 rounded-full bg-merso-navy px-3 py-1 text-[11px] font-bold uppercase tracking-wide text-white">{{ $badge }}</span>
        @endif
        @if ($outOfStock)
            <span class="absolute bottom-3 left-3 rounded-full bg-merso-dark px-2.5 py-1 text-[11px] font-extrabold text-white">Stok Habis</span>
        @elseif (!empty($originalPrice))
            <span class="absolute bottom-3 left-3 rounded-full bg-merso-accent px-2.5 py-1 text-[11px] font-extrabold text-merso-navy">
                Hemat {{ round((1 - $price / $originalPrice) * 100) }}%
            </span>
        @endif
    </div>

    <div class="flex flex-1 flex-col p-5">
        @if ($isModel && $categorySlug)
            <a href="{{ route('categories.show', $categorySlug) }}" class="w-fit text-[11px] font-bold uppercase tracking-[0.14em] text-merso-primary transition hover:text-merso-navy">{{ $categoryName }}</a>
        @else
            <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-merso-primary">{{ $categoryName }}</p>
        @endif

        <h3 class="mt-1.5 font-bold leading-snug text-merso-navy">
            @if ($detailUrl)
                <a href="{{ $detailUrl }}" class="transition hover:text-merso-primary">{{ $name }}</a>
            @else
                {{ $name }}
            @endif
        </h3>
        <p class="mt-1 line-clamp-2 text-sm text-slate-500">{{ $description }}</p>

        @if ($rating !== null)
            <div class="mt-3 flex items-center gap-1.5 text-sm">
                <x-icon name="star" class="h-4 w-4 text-merso-primary" />
                <span class="font-bold text-merso-dark">{{ number_format($rating, 1, ',', '.') }}</span>
                <span class="text-slate-400">·</span>
                <span class="text-slate-500">Terjual {{ $sold }}</span>
            </div>
        @elseif ($isModel)
            <p class="mt-3 text-sm {{ $outOfStock ? 'font-semibold text-slate-400' : 'text-slate-500' }}">
                @if ($variantCount > 0)
                    {{ $variantCount }} pilihan varian tersedia
                @else
                    {{ $outOfStock ? 'Stok habis — belum tersedia' : 'Stok tersedia: '.$stock }}
                @endif
            </p>
        @endif

        <div class="mt-4">
            @if (!empty($originalPrice))
                <p class="text-xs font-medium text-slate-400 line-through">Rp{{ number_format($originalPrice, 0, ',', '.') }}</p>
            @endif
            <p class="text-lg font-extrabold text-merso-navy">Rp{{ number_format($price, 0, ',', '.') }}</p>
        </div>

        @if ($detailUrl)
            <div class="mt-4 flex gap-2">
                <a href="{{ $detailUrl }}" class="inline-flex flex-1 items-center justify-center rounded-full border border-merso-primary/40 px-3 py-2.5 text-sm font-semibold text-merso-primary transition hover:bg-merso-light hover:text-merso-navy">
                    Lihat Detail
                </a>
                @if ($variantCount > 0)
                    <a href="{{ $detailUrl }}" class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-full bg-merso-primary px-3 py-2.5 text-sm font-semibold text-white transition hover:bg-merso-navy focus:outline-none focus:ring-4 focus:ring-merso-primary/25">
                        <x-icon name="cart" class="h-5 w-5" />
                        Pilih Varian
                    </a>
                @else
                    <form method="POST" action="{{ route('cart.items.store') }}" class="flex-1">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <input type="hidden" name="quantity" value="1">
                        <button
                            type="submit"
                            @disabled($outOfStock)
                            class="inline-flex w-full items-center justify-center gap-1.5 rounded-full px-3 py-2.5 text-sm font-semibold text-white transition focus:outline-none focus:ring-4 focus:ring-merso-primary/25 active:scale-[0.98] {{ $outOfStock ? 'cursor-not-allowed bg-slate-300' : 'bg-merso-primary hover:bg-merso-navy' }}"
                        >
                            <x-icon name="cart" class="h-5 w-5" />
                            {{ $outOfStock ? 'Stok Habis' : 'Keranjang' }}
                        </button>
                    </form>
                @endif
            </div>
        @else
            <button
                type="button"
                data-add-to-cart="{{ $name }}"
                class="mt-4 flex w-full items-center justify-center gap-2 rounded-full bg-merso-primary px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-merso-navy focus:outline-none focus:ring-4 focus:ring-merso-primary/25 active:scale-[0.98]"
            >
                <x-icon name="cart" class="h-5 w-5" />
                Tambah ke Keranjang
            </button>
        @endif
    </div>
</article>
