@props([
    'action',
    'search' => '',
    'categories' => collect(),
    'selectedCategorySlug' => '',
    'showCategoryFilter' => true,
    'resetUrl' => null,
    'searchPlaceholder' => 'Cari produk…',
])

<form method="GET" action="{{ $action }}" class="rounded-3xl border border-sky-200/70 glass-secondary p-4 shadow-[0_2px_16px_rgba(3,25,91,0.05)] sm:p-5" role="search">
    <div class="grid gap-3 md:grid-cols-[1fr_260px_auto_auto] md:items-end">
        <div>
            <label for="catalog-search" class="mb-1.5 block text-xs font-bold uppercase tracking-[0.14em] text-merso-navy">Pencarian</label>
            <div class="relative">
                <x-icon name="search" class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
                <input
                    id="catalog-search"
                    name="q"
                    type="search"
                    value="{{ $search }}"
                    placeholder="{{ $searchPlaceholder }}"
                    autocomplete="off"
                    class="w-full rounded-full border border-sky-200/70 bg-merso-light/50 py-3 pl-11 pr-4 text-sm outline-none transition placeholder:text-slate-400 focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15"
                >
            </div>
        </div>

        @if ($showCategoryFilter)
            <div>
                <label for="catalog-category" class="mb-1.5 block text-xs font-bold uppercase tracking-[0.14em] text-merso-navy">Kategori</label>
                <select
                    id="catalog-category"
                    name="category"
                    class="w-full rounded-full border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15"
                >
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->slug }}" @selected($selectedCategorySlug === $category->slug)>
                            {{ $category->name }} ({{ $category->active_products_count ?? $category->products_count ?? 0 }})
                        </option>
                    @endforeach
                </select>
            </div>
        @endif

        <button type="submit" class="btn-glass-primary rounded-full px-6 py-3 text-sm font-semibold text-white transition hover:bg-merso-navy focus:outline-none focus:ring-4 focus:ring-merso-primary/25">
            Cari Produk
        </button>

        @if ($search !== '' || ($showCategoryFilter && $selectedCategorySlug !== ''))
            <a href="{{ $resetUrl ?? $action }}" class="inline-flex items-center justify-center rounded-full border border-sky-200/70 px-5 py-3 text-sm font-semibold text-merso-dark transition hover:bg-merso-light hover:text-merso-navy">
                Atur Ulang
            </a>
        @endif
    </div>
</form>

{{-- Pilihan kategori cepat --}}
@if ($showCategoryFilter && $categories->isNotEmpty())
    <nav class="mt-4 flex gap-2 overflow-x-auto pb-1 no-scrollbar" aria-label="Filter kategori cepat">
        <a
            href="{{ $action }}"
            class="shrink-0 rounded-full px-4 py-2 text-sm font-semibold transition {{ $selectedCategorySlug === '' ? 'bg-merso-navy text-white' : 'glass-secondary text-merso-dark ring-1 ring-slate-200 hover:bg-merso-light hover:text-merso-navy' }}"
        >
            Semua
        </a>
        @foreach ($categories as $category)
            <a
                href="{{ route('products.index', array_filter(['category' => $category->slug, 'q' => $search])) }}"
                class="shrink-0 rounded-full px-4 py-2 text-sm font-semibold transition {{ $selectedCategorySlug === $category->slug ? 'bg-merso-primary text-white' : 'glass-secondary text-merso-dark ring-1 ring-slate-200 hover:bg-merso-light hover:text-merso-navy' }}"
            >
                {{ $category->name }}
            </a>
        @endforeach
    </nav>
@endif
