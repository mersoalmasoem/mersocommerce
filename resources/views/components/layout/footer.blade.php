<footer id="footer" class="bg-gradient-to-br from-merso-deep via-merso-darkblue to-merso-royal text-white">
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="grid gap-10 md:grid-cols-2 lg:grid-cols-4">
            {{-- Identitas toko --}}
            <div>
                <a href="{{ route('home') }}" class="flex items-center gap-3">
                    <span class="flex h-11 w-11 items-center justify-center rounded-2xl glass-secondary text-lg font-extrabold text-merso-navy">M</span>
                    <span class="leading-tight">
                        <span class="block text-[22px] font-extrabold tracking-[0.18em]">MERSO</span>
                        <span class="block text-[10px] font-semibold uppercase tracking-[0.14em] text-white/70">Merchandise &amp; Souvenir</span>
                    </span>
                </a>
                <p class="mt-4 text-sm leading-relaxed text-white/75">
                    Toko resmi merchandise &amp; souvenir Al-Ma'soem Bandung. Produk eksklusif untuk siswa, orang tua, alumni, dan siapa pun yang bangga menjadi bagian dari Al-Ma'soem.
                </p>
            </div>

            {{-- Belanja --}}
            <nav aria-label="Belanja">
                <h3 class="text-sm font-bold uppercase tracking-[0.16em] text-merso-accent">Belanja</h3>
                <ul class="mt-4 space-y-2.5 text-sm text-white/80">
                    <li><a href="{{ route('products.index') }}" class="transition hover:text-white">Semua Produk</a></li>
                    <li><a href="{{ route('home') }}#produk-unggulan" class="transition hover:text-white">Produk Unggulan</a></li>
                    <li><a href="{{ route('home') }}#kategori" class="transition hover:text-white">Kategori Merchandise</a></li>
                    <li><a href="{{ route('home') }}#promo" class="transition hover:text-white">Promo</a></li>
                </ul>
            </nav>

            {{-- Bantuan --}}
            <nav aria-label="Bantuan">
                <h3 class="text-sm font-bold uppercase tracking-[0.16em] text-merso-accent">Bantuan</h3>
                <ul class="mt-4 space-y-2.5 text-sm text-white/80">
                    <li><a href="#" data-coming-soon="Halaman cara belanja akan segera tersedia." class="transition hover:text-white">Cara Belanja</a></li>
                    <li><a href="#" data-coming-soon="Halaman pengiriman akan segera tersedia." class="transition hover:text-white">Pengiriman</a></li>
                    <li><a href="#" data-coming-soon="Halaman retur akan segera tersedia." class="transition hover:text-white">Pengembalian</a></li>
                    <li><a href="#" data-coming-soon="Halaman FAQ akan segera tersedia." class="transition hover:text-white">FAQ</a></li>
                </ul>
            </nav>

            {{-- Kontak --}}
            <div>
                <h3 class="text-sm font-bold uppercase tracking-[0.16em] text-merso-accent">Hubungi Kami</h3>
                <address class="mt-4 space-y-3 text-sm not-italic leading-relaxed text-white/80">
                    <p>Al-Ma'soem Bandung<br>Jalan Raya Cipacing No. 10<br>Jatinangor, Sumedang — Jawa Barat</p>
                    <p>
                        <a href="tel:+62227790123" class="transition hover:text-white">☎ (022) 779-0123</a><br>
                        <a href="mailto:halo@merso.id" class="transition hover:text-white">✉ halo@merso.id</a>
                    </p>
                    <p class="text-white/60">Senin–Sabtu · 08.00–16.00 WIB</p>
                </address>
            </div>
        </div>

        <div class="mt-12 flex flex-col items-center justify-between gap-3 border-t border-white/15 pt-6 text-xs text-white/60 sm:flex-row">
            <p>© {{ date('Y') }} MERSO — Merchandise &amp; Souvenir Al-Ma'soem Bandung. Seluruh hak cipta dilindungi.</p>
            <p>Dibuat dengan bangga di Bandung</p>
        </div>
    </div>
</footer>
