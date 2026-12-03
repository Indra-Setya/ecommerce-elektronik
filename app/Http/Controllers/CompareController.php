<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\ProductPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CompareController extends Controller
{
    public function index(Request $request): Response
    {
        $ids = collect($request->session()->get('compare_ids', []))
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->take(4)
            ->values();

        $products = Product::active()
            ->whereIn('id', $ids)
            ->with(['category', 'brand', 'primaryImage', 'variants.activeFlashSaleItem', 'specifications'])
            ->get()
            ->sortBy(fn (Product $p): int => $ids->search($p->id) ?: 0)
            ->values();

        $specKeys = $products->flatMap(
            fn (Product $p) => $p->specifications->where('is_comparable', true)->pluck('spec_key'),
        )->unique()->values()->all();

        $matrix = [];
        foreach ($specKeys as $key) {
            $values = $products->map(function (Product $p) use ($key): string {
                $spec = $p->specifications->firstWhere('spec_key', $key);

                return $spec?->spec_value ?? '—';
            })->all();

            $matrix[] = [
                'spec_key' => $key,
                'all_equal' => count(array_unique($values)) === 1,
                'values' => $values,
            ];
        }

        return Inertia::render('Catalog/Compare', [
            'products' => $products->map(fn (Product $p): array => ProductPresenter::card($p))->all(),
            'specMatrix' => $matrix,
        ]);
    }

    public function toggle(Request $request, Product $product): RedirectResponse
    {
        $ids = collect($request->session()->get('compare_ids', []))
            ->map(fn ($id): int => (int) $id)
            ->values();

        if ($ids->contains($product->id)) {
            $ids = $ids->reject(fn (int $id): bool => $id === $product->id)->values();
            $message = "{$product->name} dihapus dari daftar perbandingan.";
        } else {
            if ($ids->count() >= 4) {
                return back()->with('error', 'Maksimal 4 produk dapat dibandingkan secara bersamaan.');
            }
            $ids->push($product->id);
            $message = "{$product->name} ditambahkan ke perbandingan spesifikasi.";
        }

        $request->session()->put('compare_ids', $ids->all());

        return back()->with('info', $message);
    }

    public function clear(Request $request): RedirectResponse
    {
        $request->session()->forget('compare_ids');

        return back()->with('info', 'Daftar perbandingan telah dikosongkan.');
    }
}
