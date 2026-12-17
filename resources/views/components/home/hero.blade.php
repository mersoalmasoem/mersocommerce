@php
    $slides = [
        [
            'badge' => 'Promo Spesial Pelajar',
            'title' => 'Merchandise Resmi Al-Ma\'soem, Tampil Bangga Setiap Hari',
            'highlight' => 'Al-Ma\'soem',
            'description' => 'Kaos, tumbler, totebag, dan souvenir eksklusif khas Al-Ma\'soem Bandung — desain premium, kualitas terjamin, harga bersahabat untuk siswa.',
            'cta' => 'Belanja Sekarang',
            'href' => '#produk-unggulan',
        ],
        [
            'badge' => 'Diskon hingga 30%',
            'title' => 'Paket Souvenir Bandung untuk Orang Tersayang',
            'highlight' => 'Souvenir Bandung',
            'description' => 'Rangkaian souvenir pilihan dalam satu paket istimewa. Cocok untuk kenang-kenangan, hadiah kelulusan, dan oleh-oleh keluarga.',
            'cta' => 'Lihat Promo',
            'href' => '#promo',
        ],
        [
            'badge' => 'Koleksi Terbaru',
            'title' => 'Baru Datang: Koleksi Terbaru Apparel & Aksesoris Terkini',
            'highlight' => 'Koleksi Terbaru',
            'description' => 'Jelajahi produk terbaru MERSO dengan sentuhan desain modern khas Al-Ma\'soem. Stok terbatas untuk setiap edisi.',
            'cta' => 'Produk Terbaru',
            'href' => '#produk-terbaru',
        ],
    ];
@endphp

<section class="relative overflow-hidden" aria-label="Banner promosi">
    {{-- Panel hero melayang di atas background liquid --}}
    <div class="absolute inset-x-3 top-3 bottom-3 overflow-hidden rounded-[36px] bg-gradient-to-br from-merso-darkblue via-merso-royal to-merso-electric shadow-[0_30px_70px_-24px_rgba(3,25,91,0.55)] sm:inset-x-4 sm:top-4 sm:bottom-4" aria-hidden="true"></div>
    {{-- Dekorasi latar --}}
    <div class="pointer-events-none absolute -left-20 -top-24 h-72 w-72 rounded-full bg-white/10 blur-3xl" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -bottom-32 right-0 h-96 w-96 rounded-full bg-merso-accent/20 blur-3xl" aria-hidden="true"></div>
    <span class="pointer-events-none absolute -right-6 top-6 hidden select-none text-[180px] font-extrabold leading-none text-white/5 lg:block" aria-hidden="true">M</span>

    <div class="relative mx-auto grid max-w-7xl items-center gap-10 px-4 py-14 sm:px-6 lg:grid-cols-2 lg:px-8 lg:py-20">
        {{-- Teks slider --}}
        <div class="relative min-h-[260px] sm:min-h-[240px]">
            @foreach ($slides as $index => $slide)
                <div
                    class="hero-slide {{ $index === 0 ? 'relative opacity-100' : 'pointer-events-none absolute inset-0 opacity-0' }}"
                    data-hero-slide
                    @if ($index > 0) aria-hidden="true" @endif
                >
                    <span class="inline-flex items-center gap-2 rounded-full bg-merso-accent px-4 py-1.5 text-xs font-extrabold uppercase tracking-[0.14em] text-merso-navy">
                        ✦ {{ $slide['badge'] }}
                    </span>
                    <h1 class="mt-5 text-3xl font-extrabold leading-tight text-white sm:text-4xl lg:text-[44px]">
                        @if (str_contains($slide['title'], $slide['highlight']))
                            {{ Str::before($slide['title'], $slide['highlight']) }}<span class="text-merso-accent">{{ $slide['highlight'] }}</span>{{ Str::after($slide['title'], $slide['highlight']) }}
                        @else
                            {{ $slide['title'] }}
                        @endif
                    </h1>
                    <p class="mt-4 max-w-lg text-base leading-relaxed text-white/80">{{ $slide['description'] }}</p>
                    <div class="mt-7 flex flex-wrap items-center gap-3">
                        <a href="{{ $slide['href'] }}" class="glass-highlight inline-flex items-center gap-2 rounded-full px-6 py-3 text-sm font-bold text-merso-navy transition hover:-translate-y-0.5">
                            {{ $slide['cta'] }}
                            <x-icon name="arrow" class="h-4 w-4" />
                        </a>
                        <a href="#kategori" class="inline-flex items-center rounded-full border border-white/40 px-6 py-3 text-sm font-semibold text-white transition hover:bg-white/10">Jelajahi Kategori</a>
                    </div>
                </div>
            @endforeach

            {{-- Indikator slider --}}
            <div class="mt-8 flex items-center gap-2" role="tablist" aria-label="Geser banner promosi">
                @foreach ($slides as $index => $slide)
                    <button
                        type="button"
                        data-hero-dot="{{ $index }}"
                        class="h-2.5 rounded-full transition-all duration-300 {{ $index === 0 ? 'w-8 bg-merso-accent' : 'w-2.5 bg-white/40 hover:bg-white/70' }}"
                        aria-label="Banner {{ $index + 1 }}"
                        @if ($index === 0) aria-current="true" @endif
                    ></button>
                @endforeach
            </div>
        </div>

        {{-- Visual kanan --}}
        <div class="relative mx-auto w-full max-w-md lg:max-w-none" aria-hidden="true">
            <div class="animate-float-soft relative rounded-[32px] border border-white/25 bg-white/10 p-5 shadow-2xl backdrop-blur">
                <div class="flex items-start gap-4">
                    <span class="flex h-28 w-24 shrink-0 flex-col items-center justify-center rounded-3xl glass-secondary text-merso-primary shadow-lg">
                        <x-icon name="shirt" class="h-12 w-12" />
                        <span class="mt-2 text-[10px] font-extrabold uppercase tracking-widest text-merso-navy">MERSO</span>
                    </span>
                    <div class="pt-2 text-white">
                        <p class="text-xs font-bold uppercase tracking-[0.18em] text-merso-accent">Edisi Eksklusif</p>
                        <p class="mt-1 text-lg font-extrabold leading-snug">Kaos Signature<br>Al-Ma'soem</p>
                        <p class="mt-1 text-sm text-white/75">Mulai Rp89.000</p>
                    </div>
                    <span class="ml-auto rounded-full bg-merso-accent px-3 py-1 text-xs font-extrabold text-merso-navy">-31%</span>
                </div>
                <div class="mt-5 grid grid-cols-3 gap-3">
                    @foreach ([['cup', 'Tumbler'], ['bag', 'Totebag'], ['gift', 'Souvenir']] as [$icon, $label])
                        <div class="flex flex-col items-center gap-1.5 rounded-2xl bg-white/15 py-4 text-white">
                            <x-icon :name="$icon" class="h-7 w-7" />
                            <span class="text-[11px] font-semibold">{{ $label }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="absolute -bottom-5 -left-2 flex items-center gap-3 rounded-2xl glass-secondary px-4 py-3 shadow-2xl sm:-left-6">
                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-merso-light text-merso-primary">
                    <x-icon name="truck" class="h-5 w-5" />
                </span>
                <span class="leading-tight">
                    <span class="block text-sm font-extrabold text-merso-navy">Pengiriman Cepat</span>
                    <span class="block text-xs text-slate-500">Dikirim dari Bandung</span>
                </span>
            </div>
            <div class="absolute -right-2 -top-5 flex items-center gap-2 rounded-full bg-merso-accent px-4 py-2 text-xs font-extrabold text-merso-navy shadow-xl sm:-right-4">
                ★ 4.9 dari pembeli
            </div>
        </div>
    </div>
</section>
