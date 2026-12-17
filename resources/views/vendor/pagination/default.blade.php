@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman">
        {{-- Mobile: Sebelumnya / Berikutnya --}}
        <div class="flex items-center justify-between gap-3 sm:hidden">
            @if ($paginator->onFirstPage())
                <span class="glass-secondary inline-flex cursor-not-allowed items-center rounded-full px-5 py-2.5 text-sm font-semibold text-slate-600 opacity-60" aria-disabled="true">
                    Sebelumnya
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="glass-secondary inline-flex items-center rounded-full px-5 py-2.5 text-sm font-semibold text-merso-navy transition hover:border-merso-primary/40 focus:outline-none focus:ring-4 focus:ring-merso-primary/20">
                    Sebelumnya
                </a>
            @endif

            <span class="text-sm font-semibold text-merso-navy">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="glass-secondary inline-flex items-center rounded-full px-5 py-2.5 text-sm font-semibold text-merso-navy transition hover:border-merso-primary/40 focus:outline-none focus:ring-4 focus:ring-merso-primary/20">
                    Berikutnya
                </a>
            @else
                <span class="glass-secondary inline-flex cursor-not-allowed items-center rounded-full px-5 py-2.5 text-sm font-semibold text-slate-600 opacity-60" aria-disabled="true">
                    Berikutnya
                </span>
            @endif
        </div>

        {{-- Desktop/tablet: info + daftar halaman --}}
        <div class="hidden items-center justify-between gap-4 sm:flex">
            <p class="text-sm text-slate-600">
                Menampilkan
                @if ($paginator->firstItem())
                    <span class="font-bold text-merso-navy">{{ $paginator->firstItem() }}</span>
                    sampai
                    <span class="font-bold text-merso-navy">{{ $paginator->lastItem() }}</span>
                @else
                    <span class="font-bold text-merso-navy">{{ $paginator->count() }}</span>
                @endif
                dari
                <span class="font-bold text-merso-navy">{{ $paginator->total() }}</span>
                hasil
            </p>

            <div class="flex items-center gap-1.5">
                {{-- Previous Page Link --}}
                @if ($paginator->onFirstPage())
                    <span aria-disabled="true" aria-label="Halaman sebelumnya">
                        <span class="glass-secondary inline-flex h-10 min-w-10 cursor-not-allowed items-center justify-center rounded-full px-3 text-sm font-semibold text-slate-600 opacity-60" aria-hidden="true">
                            <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                            </svg>
                        </span>
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="glass-secondary inline-flex h-10 min-w-10 items-center justify-center rounded-full px-3 text-sm font-semibold text-merso-navy transition hover:border-merso-primary/40 focus:outline-none focus:ring-4 focus:ring-merso-primary/20" aria-label="Halaman sebelumnya">
                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                        </svg>
                    </a>
                @endif

                {{-- Pagination Elements --}}
                @foreach ($elements as $element)
                    {{-- "Three Dots" Separator --}}
                    @if (is_string($element))
                        <span aria-disabled="true">
                            <span class="inline-flex h-10 items-center justify-center px-2 text-sm font-semibold text-slate-600">{{ $element }}</span>
                        </span>
                    @endif

                    {{-- Array Of Links --}}
                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page">
                                    <span class="btn-glass-primary inline-flex h-10 min-w-10 cursor-default items-center justify-center rounded-full px-3 text-sm font-bold text-white">{{ $page }}</span>
                                </span>
                            @else
                                <a href="{{ $url }}" class="glass-secondary inline-flex h-10 min-w-10 items-center justify-center rounded-full px-3 text-sm font-semibold text-merso-navy transition hover:border-merso-primary/40 focus:outline-none focus:ring-4 focus:ring-merso-primary/20" aria-label="Ke halaman {{ $page }}">
                                    {{ $page }}
                                </a>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                {{-- Next Page Link --}}
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="glass-secondary inline-flex h-10 min-w-10 items-center justify-center rounded-full px-3 text-sm font-semibold text-merso-navy transition hover:border-merso-primary/40 focus:outline-none focus:ring-4 focus:ring-merso-primary/20" aria-label="Halaman berikutnya">
                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010-1.414l-4 4a1 1 0 010 4z" clip-rule="evenodd" />
                        </svg>
                    </a>
                @else
                    <span aria-disabled="true" aria-label="Halaman berikutnya">
                        <span class="glass-secondary inline-flex h-10 min-w-10 cursor-not-allowed items-center justify-center rounded-full px-3 text-sm font-semibold text-slate-600 opacity-60" aria-hidden="true">
                            <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010-1.414l-4 4a1 1 0 010 4z" clip-rule="evenodd" />
                            </svg>
                        </span>
                    </span>
                @endif
            </div>
        </div>
    </nav>
@endif
