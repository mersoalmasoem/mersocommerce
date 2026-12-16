@props([
    'id',
    'title',
    'subtitle',
    'products',
    'accent' => false,
    'emptyMessage' => 'Belum ada produk yang ditampilkan saat ini.',
])

<section id="{{ $id }}" class="scroll-mt-36 {{ $accent ? 'bg-merso-light/50' : 'glass-secondary' }}">
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-extrabold uppercase tracking-[0.2em] text-merso-primary">Koleksi MERSO</p>
                <h2 class="mt-2 text-2xl font-extrabold text-merso-navy sm:text-3xl">{{ $title }}</h2>
                <p class="mt-1.5 max-w-xl text-sm text-slate-500">{{ $subtitle }}</p>
            </div>
            <a href="{{ route('products.index') }}" class="inline-flex items-center gap-1.5 rounded-full border border-merso-primary/30 px-4 py-2 text-sm font-semibold text-merso-primary transition hover:bg-merso-primary hover:text-white">
                Lihat Semua
                <x-icon name="arrow" class="h-4 w-4" />
            </a>
        </div>

        @if ($products->isEmpty())
            <div class="mt-8 rounded-3xl border border-dashed border-merso-primary/40 glass-secondary px-6 py-10 text-center">
                <p class="font-bold text-merso-navy">{{ $emptyMessage }}</p>
                <p class="mt-1 text-sm text-slate-500">Kamu tetap bisa menjelajahi seluruh koleksi melalui katalog.</p>
            </div>
        @else
            <div class="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4" data-product-grid>
                @foreach ($products as $product)
                    <x-product.card :product="$product" />
                @endforeach
            </div>
        @endif

        <p class="no-results mt-8 hidden rounded-3xl border border-dashed border-merso-primary/40 glass-secondary px-6 py-10 text-center text-sm text-slate-500" data-no-results>
            Tidak ada produk yang cocok dengan pencarianmu. Coba kata kunci lain, ya.
        </p>
    </div>
</section>
