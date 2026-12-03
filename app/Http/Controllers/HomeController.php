<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\FlashSale;
use App\Models\Product;
use App\Models\ProductBundle;
use App\Models\Voucher;
use App\Support\ProductPresenter;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(): Response
    {
        $categories = Category::active()
            ->withCount(['products' => fn ($q) => $q->active()])
            ->orderBy('sort_order')
            ->get();

        $brands = Brand::active()
            ->withCount(['products' => fn ($q) => $q->active()])
            ->get();

        $featuredProducts = Product::active()
            ->where('is_featured', true)
            ->with(['category', 'brand', 'primaryImage', 'variants.activeFlashSaleItem', 'specifications'])
            ->orderByDesc('sold_count')
            ->limit(8)
            ->get()
            ->map(fn (Product $product): array => ProductPresenter::card($product));

        $bestSellers = Product::active()
            ->with(['category', 'brand', 'primaryImage', 'variants.activeFlashSaleItem', 'specifications'])
            ->orderByDesc('sold_count')
            ->limit(4)
            ->get()
            ->map(fn (Product $product): array => ProductPresenter::card($product));

        $liveFlashSale = FlashSale::currentlyLive()
            ->with([
                'items.variant.product.primaryImage',
                'items.variant.product.brand',
                'items.variant.product.category',
            ])
            ->first();

        $flashSalePayload = null;
        if ($liveFlashSale) {
            $flashSalePayload = [
                'id' => $liveFlashSale->id,
                'title' => $liveFlashSale->title,
                'banner_text' => $liveFlashSale->banner_text,
                'ends_at' => $liveFlashSale->ends_at->toIso8601String(),
                'items' => $liveFlashSale->items
                    ->filter(fn ($item): bool => $item->variant !== null && $item->variant->product !== null)
                    ->map(function ($item): array {
                        $variant = $item->variant;
                        $product = $variant->product;
                        $discount = $variant->price > 0
                            ? (int) round((($variant->price - $item->flash_price) / $variant->price) * 100)
                            : 0;

                        return [
                            'id' => $item->id,
                            'product_id' => $product->id,
                            'product_slug' => $product->slug,
                            'product_name' => $product->name,
                            'variant_id' => $variant->id,
                            'variant_name' => $variant->name,
                            'brand_name' => $product->brand->name,
                            'image_url' => $product->primaryImage?->url ?? '/images/products/laptop.svg',
                            'regular_price' => $variant->price,
                            'flash_price' => $item->flash_price,
                            'discount_percent' => $discount,
                            'quota' => $item->quota,
                            'sold_count' => $item->sold_count,
                        ];
                    })->values()->all(),
            ];
        }

        $bundles = ProductBundle::where('is_active', true)
            ->with('items.variant.product.primaryImage')
            ->get()
            ->map(function (ProductBundle $bundle): array {
                $regularTotal = $bundle->items->sum(
                    fn ($item): int => ($item->variant?->price ?? 0) * $item->quantity,
                );

                return [
                    'id' => $bundle->id,
                    'name' => $bundle->name,
                    'slug' => $bundle->slug,
                    'description' => $bundle->description,
                    'bundle_price' => $bundle->bundle_price,
                    'regular_total' => $regularTotal,
                    'savings' => max(0, $regularTotal - $bundle->bundle_price),
                    'items' => $bundle->items->map(fn ($item): array => [
                        'product_variant_id' => $item->product_variant_id,
                        'product_name' => $item->variant?->product?->name ?? '',
                        'product_slug' => $item->variant?->product?->slug ?? '',
                        'variant_name' => $item->variant?->name ?? '',
                        'image_url' => $item->variant?->product?->primaryImage?->url ?? '/images/products/keyboard.svg',
                        'quantity' => $item->quantity,
                    ])->all(),
                ];
            });

        $vouchers = Voucher::where('is_active', true)
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->limit(3)
            ->get(['id', 'code', 'name', 'description', 'discount_type', 'discount_value', 'min_purchase_amount']);

        return Inertia::render('Home', [
            'categories' => $categories,
            'brands' => $brands,
            'featuredProducts' => $featuredProducts,
            'bestSellers' => $bestSellers,
            'flashSale' => $flashSalePayload,
            'bundles' => $bundles,
            'vouchers' => $vouchers,
        ]);
    }
}
