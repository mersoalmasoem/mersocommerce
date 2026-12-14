<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShippingMethod extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'courier_name',
        'service_name',
        'description',
        'cost',
        'estimated_delivery',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'cost' => 'decimal:2',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Label kurir · layanan bila keduanya terisi; jika tidak, nama metode apa adanya. */
    public function getCourierServiceLabelAttribute(): string
    {
        $label = collect([$this->courier_name, $this->service_name])
            ->filter(fn ($value) => trim((string) $value) !== '')
            ->implode(' · ');

        return $label !== '' ? $label : $this->name;
    }

    public function getFormattedCostAttribute(): string
    {
        return ((float) $this->cost === 0.0)
            ? 'Gratis'
            : 'Rp'.number_format((float) $this->cost, 0, ',', '.');
    }
}
