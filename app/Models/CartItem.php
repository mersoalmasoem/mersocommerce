<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'cart_id',
        'product_id',
        'product_variant_id',
        'quantity',
        'unit_price',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
        ];
    }

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    /** Subtotal item dari snapshot harga saat dimasukkan ke keranjang. */
    public function getLineSubtotalAttribute(): float
    {
        return $this->quantity * (float) $this->unit_price;
    }

    public function getFormattedUnitPriceAttribute(): string
    {
        return 'Rp'.number_format((float) $this->unit_price, 0, ',', '.');
    }

    public function getFormattedLineSubtotalAttribute(): string
    {
        return 'Rp'.number_format($this->line_subtotal, 0, ',', '.');
    }

    /** Stok terkini dari database: stok varian bila ada, jika tidak stok produk utama. */
    public function getAvailableStockAttribute(): int
    {
        return $this->variant_id_stock();
    }

    private function variant_id_stock(): int
    {
        if ($this->product_variant_id && $this->relationLoaded('variant')) {
            return (int) ($this->variant?->stock ?? 0);
        }

        if ($this->product_variant_id) {
            return (int) (ProductVariant::whereKey($this->product_variant_id)->value('stock') ?? 0);
        }

        if ($this->relationLoaded('product')) {
            return (int) ($this->product?->stock ?? 0);
        }

        return (int) (Product::whereKey($this->product_id)->value('stock') ?? 0);
    }

    /** Item masih dapat dibeli: produk & kategori aktif, varian (bila ada) aktif dan milik produk ini. */
    public function getIsAvailableAttribute(): bool
    {
        $product = $this->relationLoaded('product') ? $this->product : $this->product()->with('category')->first();

        if (! $product || ! $product->is_active || ! $product->category?->is_active) {
            return false;
        }

        if ($this->product_variant_id) {
            $variant = $this->relationLoaded('variant')
                ? $this->variant
                : $this->variant()->first();

            return $variant !== null
                && $variant->is_active
                && (int) $variant->product_id === (int) $this->product_id;
        }

        // Item tanpa varian hanya tersedia bila produk memang tidak memiliki
        // varian sama sekali — produk bervarian (termasuk seluruhnya nonaktif)
        // tidak boleh memakai stok utama sebagai pengganti.
        return $product->relationLoaded('variants')
            ? $product->variants->isEmpty()
            : ! $product->variants()->exists();
    }

    public function getExceedsStockAttribute(): bool
    {
        return $this->is_available && $this->quantity > $this->available_stock;
    }
}
