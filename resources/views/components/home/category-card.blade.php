@props(['category'])

<a
    href="{{ route('categories.show', $category['slug']) }}"
    class="group flex items-center gap-4 rounded-3xl border border-sky-200/70 glass-secondary p-5 shadow-[0_2px_16px_rgba(3,25,91,0.05)] transition duration-300 hover:-translate-y-0.5 hover:border-merso-primary/40 hover:shadow-[0_16px_32px_rgba(25,81,252,0.14)]"
>
    <span
        class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl text-white shadow-lg transition duration-300 group-hover:scale-105"
        style="background: linear-gradient(135deg, {{ $category['gradient'][0] }}, {{ $category['gradient'][1] }});"
    >
        <x-icon :name="$category['icon']" class="h-8 w-8" />
    </span>
    <span class="min-w-0">
        <span class="block truncate font-bold text-merso-navy">{{ $category['name'] }}</span>
        <span class="block line-clamp-2 text-sm leading-relaxed text-slate-500">{{ $category['description'] }}</span>
        <span class="mt-1 block text-xs font-semibold text-merso-primary">{{ $category['count'] }} produk</span>
    </span>
    <x-icon name="arrow" class="ml-auto h-5 w-5 shrink-0 text-slate-300 transition group-hover:translate-x-1 group-hover:text-merso-primary" />
</a>
