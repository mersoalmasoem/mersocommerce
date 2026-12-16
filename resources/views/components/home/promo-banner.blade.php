<section id="promo" class="scroll-mt-36 glass-secondary">
    <div class="mx-auto max-w-7xl px-4 pb-14 sm:px-6 lg:px-8">
        <div class="relative overflow-hidden rounded-[32px] bg-gradient-to-r from-merso-navy to-merso-primary px-6 py-10 sm:px-10 lg:px-14">
            <div class="pointer-events-none absolute -right-16 -top-20 h-64 w-64 rounded-full bg-merso-accent/25 blur-3xl" aria-hidden="true"></div>
            <span class="pointer-events-none absolute right-8 bottom-0 hidden select-none text-[120px] font-extrabold leading-none text-white/5 lg:block" aria-hidden="true">%</span>

            <div class="relative flex flex-col items-start gap-6 lg:flex-row lg:items-center">
                <div class="max-w-2xl">
                    <span class="inline-flex rounded-full bg-merso-accent px-4 py-1.5 text-xs font-extrabold uppercase tracking-[0.14em] text-merso-navy">Diskon hingga 30%</span>
                    <h2 class="mt-4 text-2xl font-extrabold leading-tight text-white sm:text-3xl">Paket Bundel Souvenir Bandung, lebih hemat!</h2>
                    <p class="mt-2 text-sm leading-relaxed text-white/80 sm:text-base">
                        Padukan kaos signature, tumbler, dan paket souvenir dalam satu pembelian. Gunakan kode <strong class="text-merso-accent">MERSO30</strong> saat checkout nanti.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-3 lg:ml-auto">
                    <div class="flex items-center gap-2 text-white" aria-label="Promo berakhir dalam hitung mundur contoh">
                        @foreach (['02', '14', '45'] as $i => $value)
                            <span class="flex flex-col items-center">
                                <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-white/15 text-xl font-extrabold backdrop-blur" data-countdown-part="{{ $i }}">{{ $value }}</span>
                                <span class="mt-1 text-[10px] font-semibold uppercase tracking-widest text-white/70">{{ ['Jam', 'Menit', 'Detik'][$i] }}</span>
                            </span>
                            @if ($i < 2)<span class="pb-6 text-xl font-extrabold text-white/60">:</span>@endif
                        @endforeach
                    </div>
                    <a href="#produk-terbaru" class="ml-2 inline-flex items-center gap-2 rounded-full glass-secondary px-6 py-3 text-sm font-bold text-merso-navy shadow-xl transition hover:bg-merso-accent">
                        Ambil Promo
                        <x-icon name="arrow" class="h-4 w-4" />
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
