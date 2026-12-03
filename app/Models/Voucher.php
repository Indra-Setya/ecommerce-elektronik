<?php

namespace App\Models;

use App\Enums\DiscountType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Voucher extends Model
{
    protected $fillable = [
        'code',
        'name',
        'description',
        'discount_type',
        'discount_value',
        'max_discount_amount',
        'min_purchase_amount',
        'usage_limit',
        'usage_count',
        'per_user_limit',
        'applicable_category_id',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'discount_type' => DiscountType::class,
            'discount_value' => 'integer',
            'max_discount_amount' => 'integer',
            'min_purchase_amount' => 'integer',
            'usage_limit' => 'integer',
            'usage_count' => 'integer',
            'per_user_limit' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function applicableCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'applicable_category_id');
    }

    public function calculateDiscount(int $eligibleSubtotal, int $shippingCost = 0): int
    {
        if ($eligibleSubtotal < $this->min_purchase_amount) {
            return 0;
        }

        return match ($this->discount_type) {
            DiscountType::Percentage => (function () use ($eligibleSubtotal): int {
                $discount = (int) floor($eligibleSubtotal * ($this->discount_value / 100));
                if ($this->max_discount_amount !== null) {
                    return min($discount, $this->max_discount_amount);
                }

                return $discount;
            })(),
            DiscountType::Fixed => min($this->discount_value, $eligibleSubtotal),
            DiscountType::FreeShipping => min($this->discount_value, $shippingCost),
        };
    }

    public function isValidNow(): bool
    {
        if (! $this->is_active) {
            return false;
        }
        if ($this->starts_at && $this->starts_at->isFuture()) {
            return false;
        }
        if ($this->ends_at && $this->ends_at->isPast()) {
            return false;
        }
        if ($this->usage_limit !== null && $this->usage_count >= $this->usage_limit) {
            return false;
        }

        return true;
    }
}
