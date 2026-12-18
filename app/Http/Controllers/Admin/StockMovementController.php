<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Services\StockMovementService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StockMovementController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->resolveFilters($request);

        $baseQuery = $this->filteredMovementsQuery($filters);

        $movements = (clone $baseQuery)
            ->with('user')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $products = Product::query()
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'stock']);

        $variants = ProductVariant::query()
            ->with('product:id,name')
            ->when($filters['product_id'], fn (Builder $query) => $query->where('product_id', $filters['product_id']))
            ->orderBy('product_id')
            ->orderBy('size')
            ->orderBy('color')
            ->orderBy('sku')
            ->get();

        // Varian terpilih di luar cakupan produk tetap ditampilkan sebagai opsi
        // agar nilai filter yang aktif tidak hilang dari tampilan.
        if ($filters['variant_id'] && ! $variants->contains('id', $filters['variant_id'])) {
            $selectedVariant = ProductVariant::query()
                ->with('product:id,name')
                ->find($filters['variant_id']);

            if ($selectedVariant) {
                $variants->push($selectedVariant);
            }
        }

        $manualVariants = ProductVariant::query()
            ->with('product:id,name')
            ->orderBy('product_id')
            ->orderBy('size')
            ->orderBy('color')
            ->orderBy('sku')
            ->get();

        return view('admin.stock-movements.index', [
            'movements' => $movements,
            'summary' => $this->buildSummary($baseQuery),
            'search' => $filters['search'],
            'dateFrom' => $filters['date_from'],
            'dateTo' => $filters['date_to'],
            'productId' => $filters['product_id'],
            'variantId' => $filters['variant_id'],
            'movementType' => $filters['type'],
            'types' => StockMovement::TYPES,
            'products' => $products,
            'variants' => $variants,
            'manualVariants' => $manualVariants,
        ]);
    }

    /**
     * Catat penyesuaian stok manual (masuk/keluar/penyesuaian saldo).
     *
     * Semua perubahan stok dilakukan oleh StockMovementService di dalam satu
     * transaksi: baris produk (dan varian bila relevan) dikunci lebih dahulu
     * dengan urutan yang sama seperti service/checkout, konsistensi
     * product_id/variant_id diverifikasi di server pada baris yang terkunci,
     * dan untuk adjustment selisih target terhadap stok saat ini dihitung
     * dari stok terkunci tersebut — tampilan stok saat ini di form hanya
     * informatif dan bukan sumber kebenaran penyimpanan.
     */
    public function store(Request $request, StockMovementService $stockMovements): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'string', Rule::in([
                StockMovement::TYPE_MANUAL_IN,
                StockMovement::TYPE_MANUAL_OUT,
                StockMovement::TYPE_ADJUSTMENT,
            ])],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'quantity' => ['nullable', 'required_if:type,'.StockMovement::TYPE_MANUAL_IN.','.StockMovement::TYPE_MANUAL_OUT, 'integer', 'min:1'],
            'target_stock' => ['nullable', 'required_if:type,'.StockMovement::TYPE_ADJUSTMENT, 'integer', 'min:0'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $type = $validated['type'];
        $reason = trim((string) ($validated['reason'] ?? '')) ?: null;
        $actor = $request->user();

        $result = DB::transaction(function () use ($validated, $type, $reason, $stockMovements, $actor) {
            $product = Product::query()->lockForUpdate()->findOrFail($validated['product_id']);

            $variant = null;

            if ($product->variants()->exists()) {
                if (empty($validated['variant_id'])) {
                    throw ValidationException::withMessages([
                        'variant_id' => 'Varian wajib dipilih untuk produk yang memiliki varian.',
                    ]);
                }

                $variant = ProductVariant::query()
                    ->lockForUpdate()
                    ->whereKey($validated['variant_id'])
                    ->where('product_id', $product->id)
                    ->first();

                if (! $variant) {
                    throw ValidationException::withMessages([
                        'variant_id' => 'Varian yang dipilih tidak termasuk produk terpilih.',
                    ]);
                }
            } elseif (! empty($validated['variant_id'])) {
                throw ValidationException::withMessages([
                    'variant_id' => 'Produk ini tidak memiliki varian; kosongkan pilihan varian.',
                ]);
            }

            $currentStock = (int) ($variant?->stock ?? $product->stock);

            $delta = match ($type) {
                StockMovement::TYPE_MANUAL_IN => (int) $validated['quantity'],
                StockMovement::TYPE_MANUAL_OUT => -(int) $validated['quantity'],
                StockMovement::TYPE_ADJUSTMENT => (int) $validated['target_stock'] - $currentStock,
                default => 0,
            };

            if ($type === StockMovement::TYPE_ADJUSTMENT && $delta === 0) {
                throw ValidationException::withMessages([
                    'target_stock' => "Saldo fisik aktual sama dengan stok saat ini ({$currentStock}); tidak ada penyesuaian untuk dicatat.",
                ]);
            }

            if ($variant) {
                $stockMovements->applyToVariant($variant->id, $delta, $type, $reason, $actor);
            } else {
                $stockMovements->applyToProduct($product->id, $delta, $type, $reason, $actor);
            }

            return [
                'productName' => $product->name,
                'delta' => $delta,
                'stockAfter' => $currentStock + $delta,
            ];
        });

        $label = match ($type) {
            StockMovement::TYPE_MANUAL_IN => 'Stok masuk',
            StockMovement::TYPE_MANUAL_OUT => 'Stok keluar',
            default => 'Penyesuaian stok',
        };

        $signedDelta = ($result['delta'] > 0 ? '+' : '').number_format($result['delta'], 0, ',', '.');
        $stockAfter = number_format($result['stockAfter'], 0, ',', '.');

        return redirect()->route('admin.stock-movements.index')
            ->with('success', "{$label} untuk {$result['productName']} berhasil dicatat ({$signedDelta}). Stok sekarang {$stockAfter}.");
    }

    /**
     * Validasi & normalisasi parameter filter daftar riwayat.
     *
     * @return array{search: string, date_from: ?string, date_to: ?string, product_id: ?int, variant_id: ?int, type: ?string}
     */
    private function resolveFilters(Request $request): array
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'type' => ['nullable', 'string', Rule::in(array_keys(StockMovement::TYPES))],
        ]);

        $dateFrom = $validated['date_from'] ?? null;
        $dateTo = $validated['date_to'] ?? null;

        if ($dateFrom && $dateTo && Carbon::parse($dateFrom)->gt(Carbon::parse($dateTo))) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        return [
            'search' => trim((string) ($validated['q'] ?? '')),
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'product_id' => isset($validated['product_id']) ? (int) $validated['product_id'] : null,
            'variant_id' => isset($validated['variant_id']) ? (int) $validated['variant_id'] : null,
            'type' => $validated['type'] ?? null,
        ];
    }

    /**
     * Query dasar ledger terfilter, tanpa eager load/pengurutan/pagination —
     * dipakai bersama untuk daftar (dengan pagination) dan agregasi ringkasan.
     *
     * @param  array{search: string, date_from: ?string, date_to: ?string, product_id: ?int, variant_id: ?int, type: ?string}  $filters
     */
    private function filteredMovementsQuery(array $filters): Builder
    {
        return StockMovement::query()
            ->when($filters['search'] !== '', function (Builder $query) use ($filters) {
                $query->where(function (Builder $query) use ($filters) {
                    $query->where('product_name', 'like', "%{$filters['search']}%")
                        ->orWhere('product_sku', 'like', "%{$filters['search']}%")
                        ->orWhere('variant_sku', 'like', "%{$filters['search']}%")
                        ->orWhere('order_number', 'like', "%{$filters['search']}%")
                        ->orWhere('reason', 'like', "%{$filters['search']}%");
                });
            })
            ->when($filters['date_from'], fn (Builder $query) => $query->whereDate('created_at', '>=', $filters['date_from']))
            ->when($filters['date_to'], fn (Builder $query) => $query->whereDate('created_at', '<=', $filters['date_to']))
            ->when($filters['product_id'], fn (Builder $query) => $query->where('product_id', $filters['product_id']))
            ->when($filters['variant_id'], fn (Builder $query) => $query->where('product_variant_id', $filters['variant_id']))
            ->when($filters['type'], fn (Builder $query) => $query->where('type', $filters['type']));
    }

    /**
     * Ringkasan signed dari populasi terfilter dalam satu agregasi database.
     *
     * Definisi (dijelaskan juga di tampilan):
     * - Stok masuk: jumlah quantity_change positif selain opening_balance.
     * - Stok keluar: nilai mutlak jumlah quantity_change negatif selain opening_balance.
     * - Pengembalian: jumlah quantity_change bertipe return_in (rincian dari stok masuk).
     * - Penyesuaian bersih: jumlah signed manual_in/manual_out/adjustment.
     * - Saldo awal: jumlah opening_balance, dipisah dari aktivitas periode berjalan.
     *
     * @return array{totalRecords: int, totalIn: int, totalOut: int, totalReturn: int, netAdjustment: int, openingBalance: int}
     */
    private function buildSummary(Builder $query): array
    {
        $row = (clone $query)
            ->selectRaw(
                'COUNT(*) AS total_records, '.
                "COALESCE(SUM(CASE WHEN type <> 'opening_balance' AND quantity_change > 0 THEN quantity_change ELSE 0 END), 0) AS total_in, ".
                "COALESCE(SUM(CASE WHEN type <> 'opening_balance' AND quantity_change < 0 THEN quantity_change ELSE 0 END), 0) AS total_out_signed, ".
                "COALESCE(SUM(CASE WHEN type = 'return_in' THEN quantity_change ELSE 0 END), 0) AS total_return, ".
                "COALESCE(SUM(CASE WHEN type IN ('manual_in', 'manual_out', 'adjustment') THEN quantity_change ELSE 0 END), 0) AS net_adjustment, ".
                "COALESCE(SUM(CASE WHEN type = 'opening_balance' THEN quantity_change ELSE 0 END), 0) AS opening_balance"
            )
            ->first();

        return [
            'totalRecords' => (int) ($row->total_records ?? 0),
            'totalIn' => (int) ($row->total_in ?? 0),
            'totalOut' => abs((int) ($row->total_out_signed ?? 0)),
            'totalReturn' => (int) ($row->total_return ?? 0),
            'netAdjustment' => (int) ($row->net_adjustment ?? 0),
            'openingBalance' => (int) ($row->opening_balance ?? 0),
        ];
    }
}
