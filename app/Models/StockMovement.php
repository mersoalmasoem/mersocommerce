<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Catatan ledger pergerakan stok yang immutable pada level aplikasi:
 * tidak ada jalur update/delete yang disediakan.
 */
class StockMovement extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    public const TYPE_SALE_OUT = 'sale_out';

    public const TYPE_RETURN_IN = 'return_in';

    public const TYPE_MANUAL_IN = 'manual_in';

    public const TYPE_MANUAL_OUT = 'manual_out';

    public const TYPE_ADJUSTMENT = 'adjustment';

    public const TYPE_OPENING_BALANCE = 'opening_balance';

    /** @var array<string, string> */
    public const TYPES = [
        self::TYPE_SALE_OUT => 'Keluar — Penjualan',
        self::TYPE_RETURN_IN => 'Masuk — Pengembalian',
        self::TYPE_MANUAL_IN => 'Masuk — Penyesuaian Manual',
        self::TYPE_MANUAL_OUT => 'Keluar — Penyesuaian Manual',
        self::TYPE_ADJUSTMENT => 'Penyesuaian',
        self::TYPE_OPENING_BALANCE => 'Saldo Awal',
    ];

    protected $fillable = [
        'product_id',
        'product_name',
        'product_sku',
        'product_variant_id',
        'variant_sku',
        'variant_label',
        'type',
        'quantity_change',
        'stock_before',
        'stock_after',
        'reason',
        'order_id',
        'order_number',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'quantity_change' => 'integer',
            'stock_before' => 'integer',
            'stock_after' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('Ledger pergerakan stok tidak dapat diubah.');
        });

        static::deleting(function () {
            throw new LogicException('Ledger pergerakan stok tidak dapat dihapus.');
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
