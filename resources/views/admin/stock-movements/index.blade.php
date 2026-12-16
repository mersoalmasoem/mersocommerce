@extends('layouts.admin')

@section('title', 'Riwayat Stok — Admin MERSO')
@section('page-title', 'Riwayat Stok')

@php
    $num = fn ($value) => number_format((int) ($value ?? 0), 0, ',', '.');
    $signed = fn ($value) => ((int) ($value ?? 0) > 0 ? '+' : '').$num($value);
    $typeBadge = [
        \App\Models\StockMovement::TYPE_OPENING_BALANCE => 'bg-merso-light text-merso-navy',
        \App\Models\StockMovement::TYPE_SALE_OUT => 'bg-red-100 text-red-700',
        \App\Models\StockMovement::TYPE_RETURN_IN => 'bg-emerald-100 text-emerald-700',
        \App\Models\StockMovement::TYPE_MANUAL_IN => 'bg-emerald-100 text-emerald-700',
        \App\Models\StockMovement::TYPE_MANUAL_OUT => 'bg-red-100 text-red-700',
        \App\Models\StockMovement::TYPE_ADJUSTMENT => 'bg-merso-light text-merso-primary',
    ];
    $variantOptionLabel = function ($variant) use ($productId) {
        $label = collect([
            $variant->size ? 'Ukuran '.$variant->size : null,
            $variant->color ? 'Warna '.$variant->color : null,
        ])->filter()->implode(' · ');
        $prefix = $productId ? '' : (($variant->product?->name ?? 'Produk').' — ');

        return $prefix.($label !== '' ? $label : 'Tanpa keterangan').' ('.$variant->sku.')';
    };
    $manualVariantLabel = function ($variant) {
        $label = collect([
            $variant->size ? 'Ukuran '.$variant->size : null,
            $variant->color ? 'Warna '.$variant->color : null,
        ])->filter()->implode(' · ');

        return (($variant->product?->name ?? 'Produk').' — '.($label !== '' ? $label : 'Tanpa keterangan').' ('.$variant->sku.')');
    };
    $inputClass = 'w-full rounded-full border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15';
    $labelClass = 'mb-1.5 block text-xs font-bold uppercase tracking-[0.14em] text-merso-navy';
    $hasActiveFilter = $search !== '' || $dateFrom || $dateTo || $productId || $variantId || $movementType;
@endphp

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold text-merso-navy sm:text-3xl">Riwayat Pergerakan Stok</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $movements->total() }} catatan {{ $hasActiveFilter ? 'sesuai filter aktif' : 'ditampilkan' }}. Catatan yang sudah tersimpan tidak dapat diubah atau dihapus; penyesuaian baru dicatat melalui formulir di bawah.</p>
        </div>
        <a href="#penyesuaian-stok-manual" class="inline-flex items-center gap-2 btn-glass-primary rounded-full px-5 py-3 text-sm font-bold text-white shadow-lg shadow-merso-primary/25 transition hover:bg-merso-navy">+ Penyesuaian Stok</a>
    </div>

    @if ($errors->any())
        <div class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm font-semibold text-red-700" role="alert">
            <ul class="list-disc ps-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Ringkasan mengikuti hasil filter yang diterapkan --}}
    <section class="mt-6 grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-5" aria-label="Ringkasan pergerakan stok dalam hasil filter">
        <div class="rounded-3xl border border-sky-200/70 glass-secondary p-5 shadow-[0_2px_16px_rgba(3,25,91,0.05)]">
            <p class="text-xs font-bold uppercase tracking-[0.12em] text-slate-400">Total Stok Masuk</p>
            <p class="mt-1.5 text-2xl font-extrabold text-emerald-700">+{{ $num($summary['totalIn']) }}</p>
            <p class="mt-1 text-xs text-slate-400">Perubahan positif selain saldo awal</p>
        </div>
        <div class="rounded-3xl border border-sky-200/70 glass-secondary p-5 shadow-[0_2px_16px_rgba(3,25,91,0.05)]">
            <p class="text-xs font-bold uppercase tracking-[0.12em] text-slate-400">Total Stok Keluar</p>
            <p class="mt-1.5 text-2xl font-extrabold text-red-700">−{{ $num($summary['totalOut']) }}</p>
            <p class="mt-1 text-xs text-slate-400">Perubahan negatif selain saldo awal</p>
        </div>
        <div class="rounded-3xl border border-sky-200/70 glass-secondary p-5 shadow-[0_2px_16px_rgba(3,25,91,0.05)]">
            <p class="text-xs font-bold uppercase tracking-[0.12em] text-slate-400">Total Pengembalian</p>
            <p class="mt-1.5 text-2xl font-extrabold text-merso-navy">+{{ $num($summary['totalReturn']) }}</p>
            <p class="mt-1 text-xs text-slate-400">Rincian dari stok masuk</p>
        </div>
        <div class="rounded-3xl border border-sky-200/70 glass-secondary p-5 shadow-[0_2px_16px_rgba(3,25,91,0.05)]">
            <p class="text-xs font-bold uppercase tracking-[0.12em] text-slate-400">Penyesuaian Bersih</p>
            <p class="mt-1.5 text-2xl font-extrabold text-merso-navy">{{ $signed($summary['netAdjustment']) }}</p>
            <p class="mt-1 text-xs text-slate-400">Manual masuk/keluar &amp; penyesuaian</p>
        </div>
        <div class="rounded-3xl border border-merso-primary/25 bg-merso-light/60 p-5 shadow-[0_2px_16px_rgba(3,25,91,0.05)]">
            <p class="text-xs font-bold uppercase tracking-[0.12em] text-merso-primary">Saldo Awal</p>
            <p class="mt-1.5 text-2xl font-extrabold text-merso-navy">+{{ $num($summary['openingBalance']) }}</p>
            <p class="mt-1 text-xs text-slate-500">Opening balance, terpisah dari aktivitas</p>
        </div>
    </section>

    <form method="GET" action="{{ route('admin.stock-movements.index') }}" class="mt-6 grid gap-3 rounded-3xl border border-sky-200/70 glass-secondary p-4 shadow-[0_2px_16px_rgba(3,25,91,0.05)] sm:p-5 md:grid-cols-2 xl:grid-cols-3" role="search">
        <div>
            <label for="stock-movement-search" class="{{ $labelClass }}">Cari</label>
            <input id="stock-movement-search" name="q" type="search" value="{{ $search }}" placeholder="Nama/SKU produk, SKU varian, no. pesanan, alasan…"
                class="{{ $inputClass }}">
        </div>
        <div>
            <label for="stock-movement-date-from" class="{{ $labelClass }}">Tanggal Mulai</label>
            <input id="stock-movement-date-from" name="date_from" type="date" value="{{ $dateFrom }}" class="{{ $inputClass }}">
        </div>
        <div>
            <label for="stock-movement-date-to" class="{{ $labelClass }}">Tanggal Selesai</label>
            <input id="stock-movement-date-to" name="date_to" type="date" value="{{ $dateTo }}" class="{{ $inputClass }}">
        </div>
        <div>
            <label for="stock-movement-product" class="{{ $labelClass }}">Produk</label>
            <select id="stock-movement-product" name="product_id" class="{{ $inputClass }}">
                <option value="">Semua Produk</option>
                @foreach ($products as $product)
                    <option value="{{ $product->id }}" @selected((int) $productId === (int) $product->id)>{{ $product->name }} ({{ $product->sku }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="stock-movement-variant" class="{{ $labelClass }}">Varian</label>
            <select id="stock-movement-variant" name="variant_id" class="{{ $inputClass }}">
                <option value="">Semua Varian</option>
                @foreach ($variants as $variant)
                    <option value="{{ $variant->id }}" @selected((int) $variantId === (int) $variant->id)>{{ $variantOptionLabel($variant) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="stock-movement-type" class="{{ $labelClass }}">Jenis Pergerakan</label>
            <select id="stock-movement-type" name="type" class="{{ $inputClass }}">
                <option value="">Semua Jenis</option>
                @foreach ($types as $value => $label)
                    <option value="{{ $value }}" @selected($movementType === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex flex-wrap items-end gap-3 md:col-span-2 xl:col-span-3">
            <button type="submit" class="btn-glass-primary rounded-full px-5 py-3 text-sm font-bold text-white transition hover:bg-merso-navy">Terapkan Filter</button>
            @if ($hasActiveFilter)
                <a href="{{ route('admin.stock-movements.index') }}" class="rounded-full border border-sky-200/70 px-5 py-3 text-sm font-bold text-merso-dark transition hover:bg-merso-light">Atur Ulang Filter</a>
            @endif
        </div>
    </form>

    {{-- Penyesuaian stok manual: hanya super_admin (grup route admin.role); perubahan selalu lewat StockMovementService --}}
    <section id="penyesuaian-stok-manual" class="mt-6 scroll-mt-24 rounded-[28px] border border-merso-primary/25 glass-secondary p-5 shadow-[0_8px_30px_rgba(3,25,91,0.07)] sm:p-6" aria-labelledby="manual-stock-title">
        <h2 id="manual-stock-title" class="text-lg font-extrabold text-merso-navy">Penyesuaian Stok Manual</h2>
        <p class="mt-1 text-sm text-slate-500">Catat stok masuk, stok keluar, atau sesuaikan saldo berdasarkan stok fisik aktual. Setiap penyimpanan wajib beralasan dan tercatat sebagai pergerakan baru di ledger — pengubahan stok langsung tanpa catatan tidak dilakukan.</p>

        <form id="manual-stock-form" method="POST" action="{{ route('admin.stock-movements.store') }}" class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @csrf
            <div>
                <label for="manual-type" class="{{ $labelClass }}">Jenis Tindakan <span class="text-red-600">*</span></label>
                <select id="manual-type" name="type" required class="{{ $inputClass }}">
                    <option value="manual_in" @selected(old('type', 'manual_in') === 'manual_in')>Stok Masuk</option>
                    <option value="manual_out" @selected(old('type') === 'manual_out')>Stok Keluar</option>
                    <option value="adjustment" @selected(old('type') === 'adjustment')>Penyesuaian Saldo (Stok Fisik Aktual)</option>
                </select>
            </div>
            <div>
                <label for="manual-product" class="{{ $labelClass }}">Produk <span class="text-red-600">*</span></label>
                <select id="manual-product" name="product_id" required class="{{ $inputClass }}">
                    <option value="">Pilih Produk</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}" data-stock="{{ $product->stock }}" @selected((int) old('product_id') === (int) $product->id)>{{ $product->name }} ({{ $product->sku }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="manual-variant" class="{{ $labelClass }}">Varian</label>
                <select id="manual-variant" name="variant_id" class="{{ $inputClass }}">
                    <option value="">Tanpa Varian</option>
                    @foreach ($manualVariants as $variant)
                        <option value="{{ $variant->id }}" data-product-id="{{ $variant->product_id }}" data-stock="{{ $variant->stock }}" @selected((int) old('variant_id') === (int) $variant->id)>{{ $manualVariantLabel($variant) }}</option>
                    @endforeach
                </select>
                <p class="mt-1.5 text-xs text-slate-400">Wajib dipilih untuk produk yang memiliki varian; kosongkan untuk produk tanpa varian. Kesesuaian produk–varian diverifikasi server.</p>
            </div>
            <div id="manual-quantity-wrap">
                <label for="manual-quantity" class="{{ $labelClass }}">Jumlah <span class="text-red-600">*</span></label>
                <input id="manual-quantity" name="quantity" type="number" min="1" step="1" value="{{ old('quantity') }}" placeholder="Jumlah untuk stok masuk/keluar" class="{{ $inputClass }}">
            </div>
            <div id="manual-target-wrap" class="hidden">
                <label for="manual-target-stock" class="{{ $labelClass }}">Saldo Fisik Aktual <span class="text-red-600">*</span></label>
                <input id="manual-target-stock" name="target_stock" type="number" min="0" step="1" value="{{ old('target_stock') }}" placeholder="Total stok hasil opname" class="{{ $inputClass }}">
                <p class="mt-1.5 text-xs text-slate-400">Sistem menghitung selisih terhadap stok saat ini; selisih nol ditolak tanpa catatan baru.</p>
            </div>
            <div class="sm:col-span-2">
                <label for="manual-reason" class="{{ $labelClass }}">Alasan <span class="text-red-600">*</span></label>
                <textarea id="manual-reason" name="reason" rows="3" maxlength="500" required placeholder="Contoh: Opname gudang akhir pekan, ditemukan selisih…" class="w-full rounded-3xl border border-sky-200/70 bg-merso-light/50 px-4 py-3 text-sm outline-none transition focus:border-merso-primary focus:bg-white focus:ring-4 focus:ring-merso-primary/15">{{ old('reason') }}</textarea>
                <p class="mt-1.5 text-xs text-slate-400">Wajib diisi, maksimal 500 karakter.</p>
            </div>
            <div class="flex flex-col justify-end gap-2 sm:col-span-2 xl:col-span-3">
                <p id="manual-current-stock-info" class="rounded-2xl bg-merso-light/60 px-4 py-2.5 text-xs font-semibold text-merso-navy" role="status">Stok saat ini: pilih produk terlebih dahulu. Angka ini hanya informatif — stok terkini diverifikasi dan dikunci server saat penyimpanan.</p>
                <button type="submit" class="w-full btn-glass-primary rounded-full px-6 py-3 text-sm font-bold text-white shadow-lg shadow-merso-primary/25 transition hover:bg-merso-navy sm:w-auto sm:self-end">Simpan Penyesuaian</button>
            </div>
        </form>
    </section>

    <p class="mt-4 rounded-2xl bg-merso-light/60 px-5 py-3 text-xs leading-relaxed text-slate-500">
        Definisi ringkasan: stok masuk adalah jumlah perubahan positif selain <span class="font-semibold">saldo awal</span>, stok keluar adalah nilai mutlak perubahan negatif selain saldo awal,
        pengembalian dan penyesuaian bersih merupakan rincian dari arus masuk/keluar tersebut (bukan tambahan di luarnya), dan saldo awal selalu ditampilkan terpisah dari aktivitas pada periode filter.
        Nama produk, SKU, label varian, dan nomor pesanan yang tampil adalah snapshot pada catatan ledger.
    </p>

    <section class="mt-6 overflow-hidden rounded-[28px] border border-sky-200/70 glass-secondary shadow-[0_8px_30px_rgba(3,25,91,0.07)]" aria-label="Riwayat pergerakan stok">
        @if ($movements->isEmpty())
            <div class="px-6 py-16 text-center">
                <p class="font-extrabold text-merso-navy">Tidak ada riwayat pergerakan stok yang cocok dengan filter saat ini</p>
                <p class="mt-1 text-sm text-slate-500">Coba longgarkan kata pencarian, rentang tanggal, atau filter lainnya.</p>
                @if ($hasActiveFilter)
                    <a href="{{ route('admin.stock-movements.index') }}" class="mt-4 inline-flex rounded-full border border-sky-200/70 px-5 py-2.5 text-sm font-bold text-merso-dark transition hover:bg-merso-light">Atur Ulang Filter</a>
                @endif
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-[1180px] w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-sky-200/70 bg-merso-light/50 text-xs font-extrabold uppercase tracking-[0.12em] text-slate-500">
                            <th class="px-5 py-4">Waktu</th>
                            <th class="px-4 py-4">Produk</th>
                            <th class="px-4 py-4">Varian</th>
                            <th class="px-4 py-4">Jenis</th>
                            <th class="px-4 py-4 text-right">Perubahan</th>
                            <th class="px-4 py-4 text-right">Stok Sebelum</th>
                            <th class="px-4 py-4 text-right">Stok Sesudah</th>
                            <th class="px-4 py-4">Pesanan</th>
                            <th class="px-4 py-4">Alasan</th>
                            <th class="px-5 py-4">Pelaku</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($movements as $movement)
                            <tr class="transition hover:bg-merso-light/30">
                                <td class="whitespace-nowrap px-5 py-3.5 text-slate-600">
                                    @if ($movement->created_at)
                                        {{ $movement->created_at->format('d M Y') }}<span class="block text-xs text-slate-400">{{ $movement->created_at->format('H:i') }} WIB</span>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="block font-bold text-merso-navy">{{ $movement->product_name }}</span>
                                    <span class="block text-xs text-slate-500">{{ $movement->product_sku }}</span>
                                </td>
                                <td class="px-4 py-3.5 text-slate-600">
                                    @if ($movement->variant_label || $movement->variant_sku)
                                        @if ($movement->variant_label)
                                            <span class="block font-semibold text-merso-dark">{{ $movement->variant_label }}</span>
                                        @endif
                                        @if ($movement->variant_sku)
                                            <span class="block text-xs text-slate-500">{{ $movement->variant_sku }}</span>
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-block whitespace-nowrap rounded-full px-2.5 py-1 text-[11px] font-extrabold {{ $typeBadge[$movement->type] ?? 'bg-slate-100 text-slate-700' }}">{{ $movement->type_label }}</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-right font-extrabold {{ $movement->quantity_change > 0 ? 'text-emerald-700' : ($movement->quantity_change < 0 ? 'text-red-700' : 'text-slate-500') }}">{{ $signed($movement->quantity_change) }}</td>
                                <td class="px-4 py-3.5 text-right text-slate-600">{{ $num($movement->stock_before) }}</td>
                                <td class="px-4 py-3.5 text-right font-bold text-merso-navy">{{ $num($movement->stock_after) }}</td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-slate-600">{{ $movement->order_number ?? '—' }}</td>
                                <td class="max-w-[240px] px-4 py-3.5 text-slate-600">{{ $movement->reason ?? '—' }}</td>
                                <td class="px-5 py-3.5 text-slate-600">
                                    @if ($movement->user)
                                        <span class="block font-semibold text-merso-dark">{{ $movement->user->name }}</span>
                                        <span class="block text-xs text-slate-400">{{ $movement->user->role_label }}</span>
                                    @else
                                        Sistem
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <div class="mt-6">
        {{ $movements->links() }}
    </div>

    {{-- Peningkatan progresif saja: server tetap memvalidasi seluruh input; tanpa JS form tetap dapat digunakan --}}
    <script>
        (function () {
            var form = document.getElementById('manual-stock-form');
            if (!form) return;

            var typeSelect = document.getElementById('manual-type');
            var productSelect = document.getElementById('manual-product');
            var variantSelect = document.getElementById('manual-variant');
            var quantityWrap = document.getElementById('manual-quantity-wrap');
            var targetWrap = document.getElementById('manual-target-wrap');
            var quantityInput = document.getElementById('manual-quantity');
            var targetInput = document.getElementById('manual-target-stock');
            var info = document.getElementById('manual-current-stock-info');
            var defaultInfo = info.textContent;

            function formatNumber(value) {
                return Number(value || 0).toLocaleString('id-ID');
            }

            function updateTypeFields() {
                var isAdjustment = typeSelect.value === 'adjustment';
                quantityWrap.classList.toggle('hidden', isAdjustment);
                targetWrap.classList.toggle('hidden', !isAdjustment);
                quantityInput.required = !isAdjustment;
                targetInput.required = isAdjustment;
            }

            function selectedOption(select) {
                return select.options[select.selectedIndex];
            }

            function updateCurrentStockInfo() {
                var variantOption = selectedOption(variantSelect);
                if (variantSelect.value && variantOption) {
                    info.textContent = 'Stok varian saat ini: ' + formatNumber(variantOption.dataset.stock) + ' (informasi saja — stok terkini diverifikasi dan dikunci server saat penyimpanan).';
                    return;
                }

                var productOption = selectedOption(productSelect);
                if (productSelect.value && productOption) {
                    info.textContent = 'Stok utama produk saat ini: ' + formatNumber(productOption.dataset.stock) + ' (informasi saja — stok terkini diverifikasi dan dikunci server saat penyimpanan).';
                    return;
                }

                info.textContent = defaultInfo;
            }

            function syncVariantOptions() {
                var productId = productSelect.value;
                Array.prototype.forEach.call(variantSelect.options, function (option) {
                    if (!option.value) return;
                    option.hidden = !!productId && option.dataset.productId !== productId;
                });

                if (productId && variantSelect.value) {
                    var current = selectedOption(variantSelect);
                    if (current && current.dataset.productId !== productId) {
                        variantSelect.value = '';
                    }
                }

                updateCurrentStockInfo();
            }

            typeSelect.addEventListener('change', updateTypeFields);
            productSelect.addEventListener('change', syncVariantOptions);
            variantSelect.addEventListener('change', updateCurrentStockInfo);

            updateTypeFields();
            syncVariantOptions();
        })();
    </script>
@endsection
