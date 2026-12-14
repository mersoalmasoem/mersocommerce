<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Order extends Model
{
    use HasFactory;

    /** Transisi status pesanan yang valid: status asal => status tujuan yang diizinkan. */
    public const ORDER_STATUS_TRANSITIONS = [
        'pending' => ['processing', 'cancelled'],
        'processing' => ['shipped', 'cancelled'],
        'shipped' => ['completed'],
        'completed' => [],
        'cancelled' => [],
    ];

    protected $fillable = [
        'order_number',
        'user_id',
        'user_address_id',
        'recipient_name',
        'recipient_phone',
        'shipping_address',
        'province',
        'city',
        'district',
        'village',
        'postal_code',
        'subtotal',
        'shipping_cost',
        'discount_amount',
        'total_amount',
        'shipping_method_id',
        'payment_method_id',
        'payment_method_name',
        'payment_method_code',
        'payment_type',
        'bank_name',
        'payment_account_number',
        'payment_account_name',
        'payment_instructions',
        'qris_image',
        'shipping_method_name',
        'shipping_courier_name',
        'shipping_service_name',
        'shipping_estimated_delivery',
        'payment_status',
        'order_status',
        'notes',
        'payment_verified_at',
        'payment_verified_by',
        'payment_rejection_reason',
        'courier_name',
        'tracking_number',
        'shipped_at',
        'cancelled_at',
        'cancellation_reason',
        'stock_restored_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'shipping_cost' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'payment_verified_at' => 'datetime',
            'shipped_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'stock_restored_at' => 'datetime',
        ];
    }

    /**
     * Scope kanonis pendapatan: hanya pesanan yang benar-benar dibayar dan tidak dibatalkan.
     *
     * payment_status 'paid' secara otomatis mengecualikan pending/failed/refunded;
     * filter order_status '!= cancelled' menjadi pengaman tambahan terhadap data anomali.
     */
    public function scopeRevenueEligible(Builder $query): Builder
    {
        return $query->where('payment_status', 'paid')
            ->where('order_status', '!=', 'cancelled');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function userAddress(): BelongsTo
    {
        return $this->belongsTo(UserAddress::class);
    }

    public function shippingMethod(): BelongsTo
    {
        return $this->belongsTo(ShippingMethod::class);
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->oldest();
    }

    public function paymentVerifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payment_verified_by');
    }

    /** @return array<int, string> Status tujuan yang valid dari status pesanan saat ini. */
    public function allowedNextOrderStatuses(): array
    {
        return self::ORDER_STATUS_TRANSITIONS[$this->order_status] ?? [];
    }

    public function canTransitionOrderStatusTo(string $targetStatus): bool
    {
        return in_array($targetStatus, $this->allowedNextOrderStatuses(), true);
    }

    public function getRouteKeyName(): string
    {
        return 'order_number';
    }

    public static function generateOrderNumber(): string
    {
        do {
            $orderNumber = 'MRS-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6));
        } while (static::query()->where('order_number', $orderNumber)->exists());

        return $orderNumber;
    }

    /** Nama metode pembayaran untuk tampilan: snapshot pesanan didahulukan, fallback relasi metode. */
    public function getPaymentMethodDisplayNameAttribute(): ?string
    {
        return $this->payment_method_name ?? $this->paymentMethod?->name;
    }

    /** Nama metode pengiriman untuk tampilan: snapshot pesanan didahulukan, fallback relasi metode. */
    public function getShippingMethodDisplayNameAttribute(): ?string
    {
        return $this->shipping_method_name ?? $this->shippingMethod?->name;
    }

    /** Estimasi pengiriman untuk tampilan: snapshot pesanan didahulukan, fallback relasi metode. */
    public function getShippingEstimatedDeliveryDisplayAttribute(): ?string
    {
        return $this->shipping_estimated_delivery ?? $this->shippingMethod?->estimated_delivery;
    }

    /** URL gambar QRIS dari salinan snapshot milik pesanan ini (bukan file QRIS metode aktif). */
    public function getQrisImageUrlAttribute(): ?string
    {
        if (! $this->qris_image) {
            return null;
        }

        if (str_starts_with($this->qris_image, 'http://') || str_starts_with($this->qris_image, 'https://')) {
            return $this->qris_image;
        }

        return Storage::disk('public')->exists($this->qris_image)
            ? url('/storage/'.$this->qris_image)
            : null;
    }

    public function getPaymentStatusLabelAttribute(): string
    {
        return match ($this->payment_status) {
            'pending' => 'Menunggu Pembayaran',
            'paid' => 'Lunas',
            'failed' => 'Gagal',
            'refunded' => 'Dikembalikan',
            default => Str::headline($this->payment_status),
        };
    }

    public function getOrderStatusLabelAttribute(): string
    {
        return match ($this->order_status) {
            'pending' => 'Pesanan Dibuat',
            'processing' => 'Sedang Diproses',
            'shipped' => 'Dikirim',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            default => Str::headline($this->order_status),
        };
    }

    public function getFormattedSubtotalAttribute(): string
    {
        return $this->formatMoney($this->subtotal);
    }

    public function getFormattedShippingCostAttribute(): string
    {
        return $this->formatMoney($this->shipping_cost);
    }

    public function getFormattedDiscountAmountAttribute(): string
    {
        return $this->formatMoney($this->discount_amount);
    }

    public function getFormattedTotalAmountAttribute(): string
    {
        return $this->formatMoney($this->total_amount);
    }

    /** Alias lama dari formatted_total_amount. */
    public function getFormattedTotalAttribute(): string
    {
        return $this->formatted_total_amount;
    }

    private function formatMoney($value): string
    {
        return 'Rp'.number_format((float) $value, 0, ',', '.');
    }
}
