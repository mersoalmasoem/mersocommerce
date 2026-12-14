<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'sku',
        'description',
        'price',
        'compare_at_price',
        'stock',
        'image',
        'is_active',
        'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'compare_at_price' => 'integer',
            'stock' => 'integer',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function activeVariants(): HasMany
    {
        return $this->variants()->where('is_active', true);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function hasOrderHistory(): bool
    {
        return $this->relationLoaded('orderItems')
            ? $this->orderItems->isNotEmpty()
            : $this->orderItems()->exists();
    }

    public function hasActiveVariants(): bool
    {
        return $this->relationLoaded('activeVariants')
            ? $this->activeVariants->isNotEmpty()
            : $this->activeVariants()->exists();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function scopeSearch(Builder $query, ?string $search): Builder
    {
        if ($search === null || trim($search) === '') {
            return $query;
        }

        return $query->where('name', 'like', '%'.trim($search).'%');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function getFormattedPriceAttribute(): string
    {
        return 'Rp'.number_format($this->price, 0, ',', '.');
    }

    public function getFormattedCompareAtPriceAttribute(): ?string
    {
        return $this->compare_at_price
            ? 'Rp'.number_format($this->compare_at_price, 0, ',', '.')
            : null;
    }

    /** Persentase diskon bila harga coret lebih besar dari harga jual, selain itu null. */
    public function getDiscountPercentageAttribute(): ?int
    {
        if (! $this->compare_at_price || $this->compare_at_price <= $this->price || $this->compare_at_price <= 0) {
            return null;
        }

        return (int) round((1 - $this->price / $this->compare_at_price) * 100);
    }

    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image) {
            return null;
        }

        if (str_starts_with($this->image, 'http://') || str_starts_with($this->image, 'https://')) {
            return $this->image;
        }

        // URL dibangun dari request berjalan (host/port/base path) agar dapat diakses browser
        // pada artisan serve maupun subfolder Apache, bukan APP_URL statis yang bisa salah port/path.
        // Bila file tidak ada di disk, kembalikan null agar tampilan memakai placeholder, bukan broken image.
        return Storage::disk('public')->exists($this->image)
            ? url('/storage/'.$this->image)
            : null;
    }

    public function getIsInStockAttribute(): bool
    {
        return $this->stock > 0;
    }
}
