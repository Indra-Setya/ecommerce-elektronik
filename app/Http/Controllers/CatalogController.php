<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductQuestion;
use App\Models\ProductReview;
use App\Models\ProductVariant;
use App\Support\ProductPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CatalogController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'q' => trim((string) $request->string('q', '')),
            'category' => (string) $request->string('category', ''),
            'brand' => array_filter((array) $request->input('brand', [])),
            'min_price' => $request->filled('min_price') ? (int) $request->input('min_price') : null,
            'max_price' => $request->filled('max_price') ? (int) $request->input('max_price') : null,
            'in_stock' => $request->boolean('in_stock'),
            'flash_sale' => $request->boolean('flash_sale'),
            'sort' => (string) $request->string('sort', 'popular'),
        ];

        $query = Product::active()
            ->with(['category', 'brand', 'primaryImage', 'variants.activeFlashSaleItem', 'specifications']);

        if ($filters['q'] !== '') {
            $term = '%'.strtolower($filters['q']).'%';
            $query->where(function (Builder $q) use ($term): void {
                $q->whereRaw('LOWER(name) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(short_description) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(sku_prefix) LIKE ?', [$term])
                    ->orWhereHas('brand', fn (Builder $b) => $b->whereRaw('LOWER(name) LIKE ?', [$term]));
            });
        }

        if ($filters['category'] !== '') {
            $query->whereHas('category', fn (Builder $c) => $c->where('slug', $filters['category']));
        }

        if ($filters['brand'] !== []) {
            $query->whereHas('brand', fn (Builder $b) => $b->whereIn('slug', $filters['brand']));
        }

        if ($filters['min_price'] !== null || $filters['max_price'] !== null) {
            $query->whereHas('variants', function (Builder $v) use ($filters): void {
                $v->where('is_active', true);
                if ($filters['min_price'] !== null) {
                    $v->where('price', '>=', $filters['min_price']);
                }
                if ($filters['max_price'] !== null) {
                    $v->where('price', '<=', $filters['max_price']);
                }
            });
        }

        if ($filters['in_stock']) {
            $query->whereHas('variants', fn (Builder $v) => $v->whereColumn('stock', '>', 'reserved_stock'));
        }

        if ($filters['flash_sale']) {
            $query->whereHas('variants.activeFlashSaleItem');
        }

        match ($filters['sort']) {
            'newest' => $query->latest(),
            'rating' => $query->orderByDesc('rating_avg')->orderByDesc('review_count'),
            'price_asc' => $query->orderBy(
                ProductVariant::select('price')
                    ->whereColumn('product_id', 'products.id')
                    ->where('is_active', true)
                    ->orderBy('price')
                    ->limit(1),
            ),
            'price_desc' => $query->orderByDesc(
                ProductVariant::select('price')
                    ->whereColumn('product_id', 'products.id')
                    ->where('is_active', true)
                    ->orderByDesc('price')
                    ->limit(1),
            ),
            default => $query->orderByDesc('sold_count')->orderByDesc('is_featured'),
        };

        $products = $query->paginate(12)->withQueryString()
            ->through(fn (Product $product): array => ProductPresenter::card($product));

        return Inertia::render('Catalog/Index', [
            'products' => $products,
            'categories' => Category::active()->orderBy('sort_order')->get(['id', 'name', 'slug', 'icon']),
            'brands' => Brand::active()->orderBy('name')->get(['id', 'name', 'slug']),
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, Product $product): Response
    {
        abort_unless($product->is_active, 404);

        $product->load([
            'category',
            'brand',
            'images',
            'variants.activeFlashSaleItem.flashSale',
            'specifications',
            'reviews' => fn ($q) => $q->where('is_approved', true)->with('user:id,name')->latest(),
            'questions' => fn ($q) => $q->where('is_published', true)->with(['user:id,name', 'answeredBy:id,name'])->latest(),
        ]);

        // Track recently viewed in session
        if ($request->hasSession()) {
            $recent = collect($request->session()->get('recently_viewed', []))
                ->reject(fn ($id): bool => (int) $id === $product->id)
                ->prepend($product->id)
                ->take(6)
                ->values()
                ->all();
            $request->session()->put('recently_viewed', $recent);
        }

        $canReview = false;
        if ($request->user()) {
            $canReview = Order::where('user_id', $request->user()->id)
                ->where('status', 'completed')
                ->whereHas('items', fn (Builder $q) => $q->where('product_id', $product->id))
                ->exists();
        }

        $relatedProducts = Product::active()
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->with(['category', 'brand', 'primaryImage', 'variants.activeFlashSaleItem', 'specifications'])
            ->limit(4)
            ->get()
            ->map(fn (Product $p): array => ProductPresenter::card($p));

        $groupedSpecs = $product->specifications
            ->groupBy('spec_group')
            ->map(fn ($items, $group): array => [
                'group' => $group,
                'items' => $items->map(fn ($s): array => [
                    'key' => $s->spec_key,
                    'value' => $s->spec_value,
                    'is_highlight' => $s->is_highlight,
                ])->values()->all(),
            ])->values()->all();

        return Inertia::render('Catalog/Show', [
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'sku_prefix' => $product->sku_prefix,
                'short_description' => $product->short_description,
                'description' => $product->description,
                'warranty_months' => $product->warranty_months,
                'warranty_type' => $product->warranty_type,
                'condition' => $product->condition,
                'weight_grams' => $product->weight_grams,
                'dimensions' => "{$product->length_cm} x {$product->width_cm} x {$product->height_cm} cm",
                'rating_avg' => (float) $product->rating_avg,
                'review_count' => $product->review_count,
                'sold_count' => $product->sold_count,
                'category' => $product->category->only(['id', 'name', 'slug']),
                'brand' => $product->brand->only(['id', 'name', 'slug', 'country', 'warranty_support_info', 'is_official']),
                'images' => $product->images->map(fn ($img): array => [
                    'id' => $img->id,
                    'url' => $img->url,
                    'alt_text' => $img->alt_text ?? $product->name,
                    'is_primary' => $img->is_primary,
                ])->all(),
                'variants' => $product->variants->where('is_active', true)->values()->map(function ($v): array {
                    $flash = $v->activeFlashSaleItem;

                    return [
                        'id' => $v->id,
                        'sku' => $v->sku,
                        'name' => $v->name,
                        'attributes' => $v->attributes,
                        'price' => $v->effectivePrice(),
                        'regular_price' => $v->price,
                        'compare_at_price' => $v->compare_at_price,
                        'is_flash_sale' => $flash !== null,
                        'flash_sale_ends_at' => $flash?->flashSale?->ends_at?->toIso8601String(),
                        'available_stock' => $v->availableStock(),
                        'is_default' => $v->is_default,
                    ];
                })->all(),
                'spec_groups' => $groupedSpecs,
                'reviews' => $product->reviews->map(fn (ProductReview $r): array => [
                    'id' => $r->id,
                    'user_name' => $r->user->name,
                    'rating' => $r->rating,
                    'title' => $r->title,
                    'comment' => $r->comment,
                    'pros' => $r->pros ?? [],
                    'cons' => $r->cons ?? [],
                    'is_verified_purchase' => $r->is_verified_purchase,
                    'helpful_count' => $r->helpful_count,
                    'created_at' => $r->created_at->translatedFormat('d M Y'),
                ])->all(),
                'questions' => $product->questions->map(fn (ProductQuestion $q): array => [
                    'id' => $q->id,
                    'user_name' => $q->user->name,
                    'question' => $q->question,
                    'answer' => $q->answer,
                    'answered_by' => $q->answeredBy?->name,
                    'answered_at' => $q->answered_at?->translatedFormat('d M Y'),
                    'created_at' => $q->created_at->translatedFormat('d M Y'),
                ])->all(),
            ],
            'canReview' => $canReview,
            'relatedProducts' => $relatedProducts,
        ]);
    }

    public function storeReview(Request $request, Product $product): RedirectResponse
    {
        $user = $request->user();
        $completedOrder = Order::where('user_id', $user->id)
            ->where('status', 'completed')
            ->whereHas('items', fn (Builder $q) => $q->where('product_id', $product->id))
            ->latest()
            ->first();

        if (! $completedOrder) {
            return back()->with('error', 'Hanya pembeli yang telah menyelesaikan pesanan produk ini yang dapat menulis ulasan terverifikasi.');
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['required', 'string', 'max:140'],
            'comment' => ['required', 'string', 'min:10', 'max:2000'],
            'pros' => ['nullable', 'string', 'max:300'],
            'cons' => ['nullable', 'string', 'max:300'],
        ]);

        ProductReview::create([
            'product_id' => $product->id,
            'user_id' => $user->id,
            'order_id' => $completedOrder->id,
            'rating' => $validated['rating'],
            'title' => $validated['title'],
            'comment' => $validated['comment'],
            'pros' => ! empty($validated['pros']) ? array_map('trim', explode(',', $validated['pros'])) : [],
            'cons' => ! empty($validated['cons']) ? array_map('trim', explode(',', $validated['cons'])) : [],
            'is_verified_purchase' => true,
            'is_approved' => true,
        ]);

        $stats = ProductReview::where('product_id', $product->id)
            ->where('is_approved', true)
            ->selectRaw('COUNT(*) as total, AVG(rating) as avg_rating')
            ->first();

        $product->update([
            'review_count' => (int) ($stats->total ?? 0),
            'rating_avg' => round((float) ($stats->avg_rating ?? 0), 2),
        ]);

        return back()->with('success', 'Terima kasih! Ulasan terverifikasi Anda telah dipublikasikan.');
    }

    public function storeQuestion(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'min:8', 'max:1000'],
        ]);

        ProductQuestion::create([
            'product_id' => $product->id,
            'user_id' => $request->user()->id,
            'question' => $validated['question'],
            'is_published' => true,
        ]);

        return back()->with('success', 'Pertanyaan Anda telah dikirim dan akan segera dijawab tim teknis kami.');
    }
}
