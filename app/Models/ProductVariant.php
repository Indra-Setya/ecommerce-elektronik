<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ProductVariant extends Model
{
    protected $fillable = [
        'product_id',
        'sku',
        'name',
        'attributes',
        'price',
        'compare_at_price',
        'cost_price',
        'stock',
        'reserved_stock',
        'low_stock_threshold',
        'weight_grams',
        'is_default',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attributes' => 'array',
            'price' => 'integer',
            'compare_at_price' => 'integer',
            'cost_price' => 'integer',
            'stock' => 'integer',
            'reserved_stock' => 'integer',
            'low_stock_threshold' => 'integer',
            'weight_grams' => 'integer',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->latest();
    }

    public function activeFlashSaleItem(): HasOne
    {
        return $this->hasOne(FlashSaleItem::class)
            ->whereHas('flashSale', function (Builder $query): void {
                $query->where('is_active', true)
                    ->where('starts_at', '<=', now())
                    ->where('ends_at', '>=', now());
            })
            ->whereColumn('sold_count', '<', 'quota');
    }

    public function availableStock(): int
    {
        return max(0, $this->stock - $this->reserved_stock);
    }

    public function effectivePrice(): int
    {
        $flashItem = $this->relationLoaded('activeFlashSaleItem')
            ? $this->activeFlashSaleItem
            : $this->activeFlashSaleItem()->first();

        if ($flashItem && $flashItem->sold_count < $flashItem->quota) {
            return $flashItem->flash_price;
        }

        return $this->price;
    }

    public function isLowStock(): bool
    {
        return $this->availableStock() <= $this->low_stock_threshold;
    }
}
