<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class PaymentMethod extends Model
{
    use HasFactory;

    public const TYPE_BANK_TRANSFER = 'bank_transfer';

    public const TYPE_QRIS = 'qris';

    public const TYPE_COD = 'cod';

    public const TYPE_E_WALLET = 'e_wallet';

    public const TYPE_OTHER = 'other';

    /** @var array<string, string> */
    public const TYPES = [
        self::TYPE_BANK_TRANSFER => 'Transfer Bank',
        self::TYPE_QRIS => 'QRIS',
        self::TYPE_COD => 'COD (Bayar di Tempat)',
        self::TYPE_E_WALLET => 'E-Wallet',
        self::TYPE_OTHER => 'Lainnya',
    ];

    protected $fillable = [
        'name',
        'code',
        'type',
        'description',
        'account_number',
        'account_name',
        'bank_name',
        'instructions',
        'qris_image',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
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

    /** Jenis efektif: kolom type bila terisi, jika tidak diturunkan dari code lama. */
    public function getEffectiveTypeAttribute(): string
    {
        if (! empty($this->type)) {
            return $this->type;
        }

        return match ($this->code) {
            'transfer_bank' => self::TYPE_BANK_TRANSFER,
            'qris' => self::TYPE_QRIS,
            'cod' => self::TYPE_COD,
            'e_wallet' => self::TYPE_E_WALLET,
            default => self::TYPE_OTHER,
        };
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->effective_type] ?? 'Lainnya';
    }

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

    /**
     * Kelengkapan konfigurasi per jenis pembayaran:
     * - transfer bank: nama bank, nomor rekening, dan atas nama terisi;
     * - QRIS: gambar QRIS tersedia;
     * - e-wallet: nomor dan nama pemilik akun terisi;
     * - COD/lainnya: instruksi terisi dan bukan penanda belum dikonfigurasi.
     */
    public function getIsConfiguredAttribute(): bool
    {
        return match ($this->effective_type) {
            self::TYPE_BANK_TRANSFER => ! empty($this->bank_name)
                && ! empty($this->account_number)
                && ! empty($this->account_name),
            self::TYPE_QRIS => $this->qris_image_url !== null,
            self::TYPE_E_WALLET => ! empty($this->account_number) && ! empty($this->account_name),
            default => ! empty($this->instructions)
                && ! str_contains(strtolower($this->instructions), 'belum dikonfigurasi')
                && ! str_contains(strtolower($this->instructions), 'belum diaktifkan'),
        };
    }
}
