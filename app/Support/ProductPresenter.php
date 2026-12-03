<?php

namespace App\Support;

use App\Models\Product;
use App\Models\ProductVariant;

class ProductPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function card(Product $product): array
    {
        $variants = $product->variants->where('is_active', true);
        /** @var ProductVariant|null $defaultVariant */
        $defaultVariant = $variants->sortByDesc('is_default')->sortBy('price')->first();

        $effectivePrice = $defaultVariant ? $defaultVariant->effectivePrice() : 0;
        $regularPrice = $defaultVariant?->price ?? 0;
        $compareAt = $defaultVariant?->compare_at_price;
        $isFlashSale = $defaultVariant?->activeFlashSaleItem !== null;

        $discountPercent = 0;
        if ($isFlashSale && $regularPrice > 0 && $effectivePrice < $regularPrice) {
            $discountPercent = (int) round((($regularPrice - $effectivePrice) / $regularPrice) * 100);
        } elseif ($compareAt && $compareAt > $effectivePrice) {
            $discountPercent = (int) round((($compareAt - $effectivePrice) / $compareAt) * 100);
        }

        $totalStock = $variants->sum(fn (ProductVariant $v): int => $v->availableStock());

        return [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'short_description' => $product->short_description,
            'category' => [
                'id' => $product->category->id,
                'name' => $product->category->name,
                'slug' => $product->category->slug,
            ],
            'brand' => [
                'id' => $product->brand->id,
                'name' => $product->brand->name,
                'slug' => $product->brand->slug,
                'is_official' => $product->brand->is_official,
            ],
            'image_url' => $product->primaryImage?->url ?? '/images/products/laptop.svg',
            'default_variant_id' => $defaultVariant?->id,
            'default_variant_name' => $defaultVariant?->name,
            'price' => $effectivePrice,
            'original_price' => $isFlashSale ? $regularPrice : $compareAt,
            'discount_percent' => $discountPercent,
            'is_flash_sale' => $isFlashSale,
            'is_featured' => $product->is_featured,
            'warranty_months' => $product->warranty_months,
            'rating_avg' => (float) $product->rating_avg,
            'review_count' => $product->review_count,
            'sold_count' => $product->sold_count,
            'total_stock' => $totalStock,
            'highlights' => $product->relationLoaded('specifications')
                ? $product->specifications->where('is_highlight', true)->take(3)->values()->map(fn ($s) => [
                    'key' => $s->spec_key,
                    'value' => $s->spec_value,
                ])->all()
                : [],
        ];
    }
}
