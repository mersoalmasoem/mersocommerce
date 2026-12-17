import './bootstrap';

document.addEventListener('DOMContentLoaded', () => {
    const toast = document.querySelector('#toast');
    const toastMessage = document.querySelector('#toast-message');
    let toastTimer;

    const showToast = (message) => {
        if (!toast || !toastMessage) return;
        toastMessage.textContent = message;
        toast.classList.remove('hidden');
        window.clearTimeout(toastTimer);
        toastTimer = window.setTimeout(() => toast.classList.add('hidden'), 2600);
    };

    // Pesan sukses dari server (flash session) ditampilkan sebagai toast.
    if (toast?.dataset.flashMessage) {
        showToast(toast.dataset.flashMessage);
    }

    // --- Badge keranjang (nilai awal dari server/database) ---
    const cartBadge = document.querySelector('#cart-count');
    let cartCount = Number.parseInt(cartBadge?.textContent || '0', 10) || 0;

    // Kontrol jumlah di halaman keranjang: ubah input lalu kirim form perbarui.
    document.querySelectorAll('[data-cart-delta]').forEach((button) => {
        button.addEventListener('click', () => {
            const form = button.closest('form');
            const input = form?.querySelector('input[name="quantity"]');
            if (!form || !input) return;
            const delta = Number.parseInt(button.dataset.cartDelta, 10) || 0;
            let value = (Number.parseInt(input.value, 10) || 1) + delta;
            const min = Number.parseInt(input.min || '1', 10) || 1;
            const max = Number.parseInt(input.max || '', 10);
            if (value < min) value = min;
            if (!Number.isNaN(max) && max > 0 && value > max) value = max;
            input.value = String(value);
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.submit();
            }
        });
    });

    document.querySelectorAll('[data-add-to-cart]').forEach((button) => {
        button.addEventListener('click', () => {
            cartCount += 1;
            if (cartBadge) {
                cartBadge.textContent = String(cartCount);
                cartBadge.animate(
                    [{ transform: 'scale(1)' }, { transform: 'scale(1.45)' }, { transform: 'scale(1)' }],
                    { duration: 350, easing: 'ease-out' },
                );
            }
            showToast(`${button.dataset.addToCart} ditambahkan ke keranjang.`);
        });
    });

    // --- Tautan yang fiturnya belum tersedia ---
    document.querySelectorAll('[data-coming-soon]').forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            showToast(link.dataset.comingSoon || 'Fitur ini akan segera tersedia.');
        });
    });

    // --- Menu mobile ---
    const menuButton = document.querySelector('#mobile-menu-button');
    const mobileMenu = document.querySelector('#mobile-menu');
    if (menuButton && mobileMenu) {
        menuButton.addEventListener('click', () => {
            const isOpen = !mobileMenu.classList.toggle('hidden');
            menuButton.setAttribute('aria-expanded', String(isOpen));
            menuButton.setAttribute('aria-label', isOpen ? 'Tutup menu' : 'Buka menu');
        });
        mobileMenu.querySelectorAll('a').forEach((link) => {
            link.addEventListener('click', () => {
                mobileMenu.classList.add('hidden');
                menuButton.setAttribute('aria-expanded', 'false');
            });
        });
    }

    // --- Pencarian langsung pada produk dummy di halaman utama saja ---
    // Di halaman katalog, form header dikirim ke server (/products?q=…).
    const isHomePage = document.querySelector('#produk-unggulan') !== null;
    const searchInputs = ['#search-input', '#search-input-mobile']
        .map((selector) => document.querySelector(selector))
        .filter(Boolean);
    const productCards = document.querySelectorAll('[data-product-card]');
    const searchInfo = document.querySelector('#search-info');

    const applySearch = (keyword) => {
        if (!isHomePage) return;
        const query = keyword.trim().toLowerCase();
        let visible = 0;

        productCards.forEach((card) => {
            const matches = query === '' || card.dataset.name.includes(query);
            card.classList.toggle('hidden', !matches);
            if (matches) visible += 1;
        });

        document.querySelectorAll('[data-product-grid]').forEach((grid) => {
            const section = grid.closest('section');
            const emptyState = section?.querySelector('[data-no-results]');
            const anyVisible = [...grid.querySelectorAll('[data-product-card]')].some(
                (card) => !card.classList.contains('hidden'),
            );
            emptyState?.classList.toggle('hidden', anyVisible);
        });

        if (searchInfo) {
            if (query === '') {
                searchInfo.classList.add('hidden');
                searchInfo.textContent = '';
            } else {
                searchInfo.classList.remove('hidden');
                searchInfo.textContent = `${visible} produk cocok dengan “${keyword.trim()}”`;
            }
        }
    };

    searchInputs.forEach((input) => {
        input.addEventListener('input', () => {
            searchInputs.forEach((other) => {
                if (other !== input) other.value = input.value;
            });
            applySearch(input.value);
        });
    });

    ['#search-form', '#search-form-mobile'].forEach((selector) => {
        document.querySelector(selector)?.addEventListener('submit', (event) => {
            if (!isHomePage) return; // katalog: biarkan form GET terkirim ke server
            event.preventDefault();
            document.querySelector('#produk-unggulan')?.scrollIntoView({ behavior: 'smooth' });
        });
    });

    // --- Klik kategori di homepage: saring produk dummy berdasarkan kategori ---
    document.querySelectorAll('[data-category-link], [data-category-card]').forEach((link) => {
        link.addEventListener('click', () => {
            if (!isHomePage) return;
            const category = link.dataset.categoryLink || link.dataset.categoryCard;
            if (!category) return;
            searchInputs.forEach((input) => { input.value = ''; });
            let visible = 0;
            productCards.forEach((card) => {
                const matches = card.dataset.category === category;
                card.classList.toggle('hidden', !matches);
                if (matches) visible += 1;
            });
            document.querySelectorAll('[data-product-grid]').forEach((grid) => {
                const section = grid.closest('section');
                const emptyState = section?.querySelector('[data-no-results]');
                const anyVisible = [...grid.querySelectorAll('[data-product-card]')].some(
                    (card) => !card.classList.contains('hidden'),
                );
                emptyState?.classList.toggle('hidden', anyVisible);
            });
            if (searchInfo) {
                searchInfo.classList.remove('hidden');
                searchInfo.textContent = `${visible} produk dalam kategori ${category}`;
            }
        });
    });

    // --- Slider hero (otomatis + titik indikator) ---
    const slides = document.querySelectorAll('[data-hero-slide]');
    const dots = document.querySelectorAll('[data-hero-dot]');
    let activeSlide = 0;
    let slideTimer;

    const showSlide = (index) => {
        activeSlide = index;
        slides.forEach((slide, i) => {
            const isActive = i === index;
            slide.classList.toggle('opacity-100', isActive);
            slide.classList.toggle('opacity-0', !isActive);
            slide.classList.toggle('pointer-events-none', !isActive);
            slide.classList.toggle('relative', isActive);
            slide.classList.toggle('absolute', !isActive);
            if (isActive) {
                slide.removeAttribute('aria-hidden');
            } else {
                slide.setAttribute('aria-hidden', 'true');
            }
        });
        dots.forEach((dot, i) => {
            const isActive = i === index;
            dot.classList.toggle('w-8', isActive);
            dot.classList.toggle('bg-merso-accent', isActive);
            dot.classList.toggle('w-2.5', !isActive);
            dot.classList.toggle('bg-white/40', !isActive);
            if (isActive) {
                dot.setAttribute('aria-current', 'true');
            } else {
                dot.removeAttribute('aria-current');
            }
        });
    };

    const startSlider = () => {
        window.clearInterval(slideTimer);
        slideTimer = window.setInterval(() => {
            showSlide((activeSlide + 1) % slides.length);
        }, 5000);
    };

    if (slides.length > 1) {
        const heroReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

        dots.forEach((dot) => {
            dot.addEventListener('click', () => {
                showSlide(Number(dot.dataset.heroDot));
                if (!heroReducedMotion.matches) {
                    startSlider();
                }
            });
        });

        if (!heroReducedMotion.matches) {
            startSlider();
        }

        heroReducedMotion.addEventListener?.('change', (event) => {
            if (event.matches) {
                window.clearInterval(slideTimer);
            } else {
                startSlider();
            }
        });
    }

    // --- Hitung mundur promo (contoh, kembali ke awal saat habis) ---
    const countdownParts = document.querySelectorAll('[data-countdown-part]');
    if (countdownParts.length === 3) {
        let totalSeconds = 2 * 3600 + 14 * 60 + 45;
        const pad = (value) => String(value).padStart(2, '0');

        window.setInterval(() => {
            totalSeconds = totalSeconds > 0 ? totalSeconds - 1 : 2 * 3600 + 14 * 60 + 45;
            countdownParts[0].textContent = pad(Math.floor(totalSeconds / 3600));
            countdownParts[1].textContent = pad(Math.floor((totalSeconds % 3600) / 60));
            countdownParts[2].textContent = pad(totalSeconds % 60);
        }, 1000);
    }

    // --- Halaman detail produk: varian, harga, stok, jumlah, galeri ---
    const detailRoot = document.querySelector('#product-detail');
    if (detailRoot && window.__mersoProductDetail) {
        const config = window.__mersoProductDetail;
        let variants = [];
        try {
            variants = JSON.parse(document.querySelector('#product-variants-data')?.textContent || '[]');
        } catch {
            variants = [];
        }

        const priceEl = document.querySelector('#detail-price');
        const priceNoteEl = document.querySelector('#detail-price-note');
        const stockEl = document.querySelector('#detail-stock');
        const skuEl = document.querySelector('#detail-sku');
        const hintEl = document.querySelector('#detail-variant-hint');
        const qtyInput = document.querySelector('#detail-quantity');
        const minusBtn = document.querySelector('#quantity-minus');
        const plusBtn = document.querySelector('#quantity-plus');
        const buyBtn = document.querySelector('#detail-buy-button');
        const buyLabel = document.querySelector('#detail-buy-label');
        const sizeLabel = document.querySelector('[data-selected-size-label]');
        const colorLabel = document.querySelector('[data-selected-color-label]');
        const maxStockEl = document.querySelector('#detail-max-stock');

        const state = { size: null, color: null, quantity: 1 };
        const hasSizes = document.querySelector('[data-variant-size]') !== null;
        const hasColors = document.querySelector('[data-variant-color]') !== null;
        const formatRp = (value) => `Rp${Number(value).toLocaleString('id-ID')}`;

        const findVariant = () => {
            if (!config.hasVariants) return null;
            return variants.find((variant) =>
                (!hasSizes || variant.size === state.size) &&
                (!hasColors || variant.color === state.color),
            ) || null;
        };

        const selectionComplete = () => {
            if (!config.hasVariants) return true;
            if (hasSizes && !state.size) return false;
            if (hasColors && !state.color) return false;
            return findVariant() !== null;
        };

        const currentStock = () => {
            if (!config.hasVariants) return config.baseStock;
            return findVariant()?.stock ?? 0;
        };

        const clampQuantity = () => {
            const max = Math.max(currentStock(), 1);
            let value = Number.parseInt(qtyInput.value, 10);
            if (Number.isNaN(value) || value < 1) value = 1;
            if (value > max) value = max;
            state.quantity = value;
            qtyInput.value = String(value);
            if (minusBtn) minusBtn.disabled = value <= 1 || buyBtn.disabled;
            if (plusBtn) plusBtn.disabled = value >= currentStock() || buyBtn.disabled;
        };

        const styleVariantButtons = () => {
            document.querySelectorAll('[data-variant-size]').forEach((button) => {
                const selected = button.dataset.variantSize === state.size;
                button.setAttribute('aria-pressed', String(selected));
                button.classList.toggle('bg-merso-navy', selected);
                button.classList.toggle('text-white', selected);
                button.classList.toggle('border-merso-navy', selected);
                button.classList.toggle('bg-white', !selected);
                button.classList.toggle('text-merso-dark', !selected);
            });
            document.querySelectorAll('[data-variant-color]').forEach((button) => {
                const selected = button.dataset.variantColor === state.color;
                button.setAttribute('aria-pressed', String(selected));
                button.classList.toggle('bg-merso-navy', selected);
                button.classList.toggle('text-white', selected);
                button.classList.toggle('border-merso-navy', selected);
                button.classList.toggle('bg-white', !selected);
                button.classList.toggle('text-merso-dark', !selected);
            });
            if (sizeLabel) sizeLabel.textContent = state.size || '—';
            if (colorLabel) colorLabel.textContent = state.color || '—';
        };

        const updateDetail = () => {
            styleVariantButtons();
            const variant = config.hasVariants ? findVariant() : null;
            const complete = selectionComplete();
            const stock = currentStock();
            const price = variant ? variant.price : config.basePrice;

            if (priceEl) priceEl.textContent = formatRp(price);
            if (skuEl) skuEl.textContent = variant ? variant.sku : config.baseSku;

            if (priceNoteEl) {
                if (variant && variant.price !== config.basePrice) {
                    priceNoteEl.textContent = variant.price > config.basePrice ? '(harga varian ini)' : '(harga promo varian)';
                    priceNoteEl.classList.remove('hidden');
                } else {
                    priceNoteEl.classList.add('hidden');
                    priceNoteEl.textContent = '';
                }
            }

            if (stockEl) {
                if (config.hasVariants && !complete) {
                    stockEl.textContent = findVariant() === null && ((hasSizes && state.size) || (hasColors && state.color))
                        ? '● Kombinasi varian tidak tersedia'
                        : '● Pilih varian untuk melihat ketersediaan stok';
                } else if (stock > 0) {
                    stockEl.textContent = `● Stok tersedia: ${stock}`;
                } else {
                    stockEl.textContent = '● Stok habis';
                }
            }

            if (hintEl) {
                if (config.hasVariants && !complete && ((hasSizes && state.size) || (hasColors && state.color))) {
                    hintEl.textContent = 'Kombinasi ukuran dan warna ini tidak tersedia. Silakan pilih kombinasi lain.';
                    hintEl.classList.remove('hidden');
                } else if (config.hasVariants && !complete) {
                    hintEl.textContent = 'Silakan pilih ukuran dan warna terlebih dahulu.';
                    hintEl.classList.remove('hidden');
                } else {
                    hintEl.classList.add('hidden');
                    hintEl.textContent = '';
                }
            }

            if (maxStockEl) {
                maxStockEl.textContent = config.hasVariants
                    ? `Maks. ${complete ? stock : '—'} pembelian`
                    : `Maks. ${config.baseStock} pembelian`;
            }

            const canBuy = complete && stock > 0;
            if (buyBtn) {
                buyBtn.disabled = !canBuy;
                buyBtn.classList.toggle('cursor-not-allowed', !canBuy);
                buyBtn.classList.toggle('bg-slate-300', !canBuy);
                buyBtn.classList.toggle('shadow-none', !canBuy);
                buyBtn.classList.toggle('btn-glass-primary', canBuy);
                buyBtn.classList.toggle('shadow-merso-primary/25', canBuy);
            }
            if (buyLabel) {
                buyLabel.textContent = !complete
                    ? 'Pilih Varian Dulu'
                    : (stock > 0 ? 'Tambah ke Keranjang' : 'Stok Habis');
            }
            if (qtyInput) qtyInput.disabled = !complete || stock <= 0;
            const variantInput = document.querySelector('#detail-variant-id');
            if (variantInput) variantInput.value = variant ? String(variant.id) : '';
            clampQuantity();
        };

        document.querySelectorAll('[data-variant-size]').forEach((button) => {
            button.addEventListener('click', () => {
                state.size = button.dataset.variantSize;
                state.quantity = 1;
                if (qtyInput) qtyInput.value = '1';
                updateDetail();
            });
        });

        document.querySelectorAll('[data-variant-color]').forEach((button) => {
            button.addEventListener('click', () => {
                state.color = button.dataset.variantColor;
                state.quantity = 1;
                if (qtyInput) qtyInput.value = '1';
                updateDetail();
            });
        });

        minusBtn?.addEventListener('click', () => {
            state.quantity = Math.max(1, state.quantity - 1);
            if (qtyInput) qtyInput.value = String(state.quantity);
            clampQuantity();
        });

        plusBtn?.addEventListener('click', () => {
            state.quantity += 1;
            if (qtyInput) qtyInput.value = String(state.quantity);
            clampQuantity();
        });

        qtyInput?.addEventListener('input', clampQuantity);
        qtyInput?.addEventListener('change', clampQuantity);

        // Form tambah keranjang dikirim ke server; harga & stok divalidasi ulang di server.
        const addForm = document.querySelector('#add-to-cart-form');
        addForm?.addEventListener('submit', (event) => {
            const variant = findVariant();
            const variantInput = document.querySelector('#detail-variant-id');
            if (variantInput) variantInput.value = variant ? String(variant.id) : '';
            if (!selectionComplete() || currentStock() <= 0 || state.quantity < 1 || state.quantity > currentStock()) {
                event.preventDefault();
            }
        });

        // Galeri: klik thumbnail mengganti foto utama
        const mainImage = document.querySelector('#gallery-main-image');
        document.querySelectorAll('[data-gallery-thumb]').forEach((thumb) => {
            thumb.addEventListener('click', () => {
                if (mainImage) {
                    mainImage.src = thumb.dataset.galleryThumb;
                    mainImage.alt = thumb.dataset.galleryAlt || config.productName;
                }
                document.querySelectorAll('[data-gallery-thumb]').forEach((item) => {
                    item.classList.toggle('ring-merso-primary', item === thumb);
                    item.classList.toggle('ring-transparent', item !== thumb);
                });
            });
        });

        updateDetail();
    }

    // --- Sidebar mobile dashboard admin ---
    const adminMenuButton = document.querySelector('#admin-mobile-menu-button');
    const adminMobileSidebar = document.querySelector('#admin-mobile-sidebar');
    if (adminMenuButton && adminMobileSidebar) {
        const closeButton = adminMobileSidebar.querySelector('button[data-admin-close]');
        let previousOverflow = '';

        const setAdminSidebar = (open) => {
            adminMobileSidebar.classList.toggle('hidden', !open);
            adminMobileSidebar.setAttribute('aria-hidden', String(!open));
            adminMenuButton.setAttribute('aria-expanded', String(open));

            if (open) {
                previousOverflow = document.documentElement.style.overflow;
                document.documentElement.style.overflow = 'hidden';
                closeButton?.focus();
            } else {
                document.documentElement.style.overflow = previousOverflow;
                adminMenuButton.focus();
            }
        };

        const isAdminSidebarOpen = () => !adminMobileSidebar.classList.contains('hidden');

        adminMenuButton.addEventListener('click', () => {
            setAdminSidebar(!isAdminSidebarOpen());
        });
        adminMobileSidebar.querySelectorAll('[data-admin-close]').forEach((closer) => {
            closer.addEventListener('click', () => setAdminSidebar(false));
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && isAdminSidebarOpen()) {
                setAdminSidebar(false);
            }
        });
    }

    // --- Form produk admin: slug otomatis dari nama (bila slug belum diubah manual) ---
    const productNameInput = document.querySelector('#product-name');
    const productSlugInput = document.querySelector('#product-slug');
    if (productNameInput && productSlugInput) {
        productSlugInput.addEventListener('input', () => {
            productSlugInput.dataset.touched = '1';
        });
        productNameInput.addEventListener('input', () => {
            if (productSlugInput.dataset.touched) return;
            productSlugInput.value = productNameInput.value
                .toLowerCase()
                .trim()
                .replace(/[^a-z0-9]+/g, '-')
                .replace(/^-+|-+$/g, '');
        });
    }

    // --- Form metode pembayaran admin: tampilkan field sesuai jenis terpilih ---
    // Validasi server-side tetap menjadi penentu; JS ini hanya visibilitas.
    const paymentTypeSelect = document.querySelector('#payment-type');
    if (paymentTypeSelect) {
        const paymentSections = [...document.querySelectorAll('[data-payment-fields]')];
        const accountNumberLabel = document.querySelector('[data-account-number-label]');
        const accountNameLabel = document.querySelector('[data-account-name-label]');

        const updatePaymentFields = () => {
            const type = paymentTypeSelect.value;

            paymentSections.forEach((section) => {
                const visibleFor = section.dataset.paymentFields.split(/\s+/);
                section.classList.toggle('hidden', !visibleFor.includes(type));
            });

            if (accountNumberLabel) {
                accountNumberLabel.textContent = type === 'e_wallet'
                    ? accountNumberLabel.dataset.ewalletLabel
                    : accountNumberLabel.dataset.bankLabel;
            }
            if (accountNameLabel) {
                accountNameLabel.textContent = type === 'e_wallet'
                    ? accountNameLabel.dataset.ewalletLabel
                    : accountNameLabel.dataset.bankLabel;
            }
        };

        paymentTypeSelect.addEventListener('change', updatePaymentFields);
        updatePaymentFields();
    }

    // --- Halaman checkout: ongkir dinamis & cegah submit ganda ---
    const checkoutForm = document.querySelector('#checkout-form');
    if (checkoutForm) {
        const summary = document.querySelector('#checkout-summary');
        const subtotal = Number.parseInt(summary?.dataset.subtotal || '0', 10) || 0;
        const shippingCostEl = document.querySelector('#checkout-shipping-cost');
        const totalEl = document.querySelector('#checkout-total');
        const formatRp = (value) => `Rp${Number(value).toLocaleString('id-ID')}`;

        const updateCheckoutTotal = () => {
            const selected = checkoutForm.querySelector('input[name="shipping_method_id"]:checked');
            const cost = Number.parseInt(selected?.dataset.shippingCost || '0', 10) || 0;
            if (shippingCostEl) shippingCostEl.textContent = cost === 0 ? 'Gratis' : formatRp(cost);
            if (totalEl) totalEl.textContent = formatRp(subtotal + cost);
        };

        checkoutForm
            .querySelectorAll('input[name="shipping_method_id"]')
            .forEach((radio) => radio.addEventListener('change', updateCheckoutTotal));
        updateCheckoutTotal();

        let checkoutSubmitted = false;
        checkoutForm.addEventListener('submit', (event) => {
            if (checkoutSubmitted) {
                event.preventDefault();
                return;
            }
            checkoutSubmitted = true;
            const button = document.querySelector('#checkout-submit-button');
            const label = document.querySelector('#checkout-submit-label');
            if (button) button.disabled = true;
            if (label) label.textContent = 'Memproses Pesanan…';
        });
    }
});
