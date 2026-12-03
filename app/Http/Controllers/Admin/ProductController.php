<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductSpecification;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('q', ''));

        $products = Product::with(['category:id,name', 'brand:id,name', 'primaryImage', 'variants'])
            ->when($search !== '', function ($q) use ($search): void {
                $term = '%'.strtolower($search).'%';
                $q->whereRaw('LOWER(name) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(sku_prefix) LIKE ?', [$term]);
            })
            ->latest()
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Product $p): array => [
                'id' => $p->id,
                'name' => $p->name,
                'slug' => $p->slug,
                'sku_prefix' => $p->sku_prefix,
                'category_name' => $p->category->name,
                'brand_name' => $p->brand->name,
                'image_url' => $p->primaryImage?->url ?? '/images/products/laptop.svg',
                'is_active' => $p->is_active,
                'is_featured' => $p->is_featured,
                'sold_count' => $p->sold_count,
                'variants_count' => $p->variants->count(),
                'min_price' => $p->variants->min('price') ?? 0,
                'total_stock' => $p->variants->sum('stock'),
                'variants' => $p->variants->map(fn (ProductVariant $v): array => [
                    'id' => $v->id,
                    'sku' => $v->sku,
                    'name' => $v->name,
                    'price' => $v->price,
                    'cost_price' => $v->cost_price,
                    'stock' => $v->stock,
                    'reserved_stock' => $v->reserved_stock,
                    'low_stock_threshold' => $v->low_stock_threshold,
                ])->all(),
            ]);

        return Inertia::render('Admin/Products/Index', [
            'products' => $products,
            'categories' => Category::orderBy('sort_order')->get(['id', 'name']),
            'brands' => Brand::orderBy('name')->get(['id', 'name']),
            'search' => $search,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand_id' => ['required', 'integer', 'exists:brands,id'],
            'sku_prefix' => ['required', 'string', 'max:50'],
            'short_description' => ['required', 'string', 'max:500'],
            'description' => ['required', 'string'],
            'warranty_months' => ['required', 'integer', 'min:0', 'max:120'],
            'warranty_type' => ['required', 'string', 'max:100'],
            'weight_grams' => ['required', 'integer', 'min:10'],
            'image_url' => ['required', 'string', 'max:255'],
            'is_featured' => ['boolean'],
            'variant_name' => ['required', 'string', 'max:150'],
            'variant_sku' => ['required', 'string', 'max:80', 'unique:product_variants,sku'],
            'price' => ['required', 'integer', 'min:1000'],
            'compare_at_price' => ['nullable', 'integer', 'min:1000'],
            'cost_price' => ['required', 'integer', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'spec_key' => ['nullable', 'string', 'max:120'],
            'spec_value' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($validated, $request): void {
            $baseSlug = Str::slug($validated['name']);
            $slug = Product::withTrashed()->where('slug', $baseSlug)->exists()
                ? $baseSlug.'-'.strtolower(Str::random(4))
                : $baseSlug;

            $product = Product::create([
                'category_id' => $validated['category_id'],
                'brand_id' => $validated['brand_id'],
                'name' => $validated['name'],
                'slug' => $slug,
                'sku_prefix' => strtoupper($validated['sku_prefix']),
                'short_description' => $validated['short_description'],
                'description' => $validated['description'],
                'warranty_months' => $validated['warranty_months'],
                'warranty_type' => $validated['warranty_type'],
                'weight_grams' => $validated['weight_grams'],
                'is_featured' => (bool) ($validated['is_featured'] ?? false),
                'is_active' => true,
            ]);

            ProductImage::create([
                'product_id' => $product->id,
                'url' => $validated['image_url'],
                'alt_text' => $product->name,
                'is_primary' => true,
                'sort_order' => 1,
            ]);

            $variant = ProductVariant::create([
                'product_id' => $product->id,
                'sku' => strtoupper($validated['variant_sku']),
                'name' => $validated['variant_name'],
                'attributes' => ['Edisi' => $validated['variant_name']],
                'price' => $validated['price'],
                'compare_at_price' => $validated['compare_at_price'] ?? null,
                'cost_price' => $validated['cost_price'],
                'stock' => $validated['stock'],
                'reserved_stock' => 0,
                'low_stock_threshold' => 5,
                'weight_grams' => $validated['weight_grams'],
                'is_default' => true,
                'is_active' => true,
            ]);

            StockMovement::create([
                'product_variant_id' => $variant->id,
                'user_id' => $request->user()->id,
                'type' => 'in',
                'quantity' => $validated['stock'],
                'stock_before' => 0,
                'stock_after' => $validated['stock'],
                'reference_type' => Product::class,
                'reference_id' => $product->id,
                'notes' => 'Penambahan produk baru oleh Admin',
            ]);

            if (! empty($validated['spec_key']) && ! empty($validated['spec_value'])) {
                ProductSpecification::create([
                    'product_id' => $product->id,
                    'spec_group' => 'Spesifikasi Utama',
                    'spec_key' => $validated['spec_key'],
                    'spec_value' => $validated['spec_value'],
                    'is_highlight' => true,
                    'is_comparable' => true,
                    'sort_order' => 1,
                ]);
            }
        });

        return back()->with('success', "Produk {$validated['name']} berhasil ditambahkan ke katalog.");
    }

    public function adjustStock(Request $request, ProductVariant $variant): RedirectResponse
    {
        $validated = $request->validate([
            'delta' => ['required', 'integer', 'not_in:0'],
            'price' => ['required', 'integer', 'min:1000'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($variant, $validated, $request): void {
            $locked = ProductVariant::whereKey($variant->id)->lockForUpdate()->firstOrFail();
            $before = $locked->stock;
            $after = max(0, $before + (int) $validated['delta']);

            $locked->update([
                'stock' => $after,
                'price' => $validated['price'],
            ]);

            StockMovement::create([
                'product_variant_id' => $locked->id,
                'user_id' => $request->user()->id,
                'type' => $validated['delta'] > 0 ? 'in' : 'adjustment',
                'quantity' => $validated['delta'],
                'stock_before' => $before,
                'stock_after' => $after,
                'reference_type' => 'admin_adjustment',
                'notes' => $validated['notes'] ?: 'Penyesuaian stok & harga manual oleh Admin',
            ]);
        });

        return back()->with('success', "Stok & harga varian {$variant->sku} berhasil diperbarui.");
    }

    public function toggleActive(Product $product): RedirectResponse
    {
        $product->update(['is_active' => ! $product->is_active]);

        return back()->with('info', "Status aktif {$product->name} diperbarui.");
    }
}
