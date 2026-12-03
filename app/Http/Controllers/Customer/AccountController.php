<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\UserAddress;
use App\Models\Wishlist;
use App\Support\ProductPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Account/Index', [
            'addresses' => $user->addresses()->orderByDesc('is_default')->latest()->get(),
            'stats' => [
                'orders_count' => $user->orders()->count(),
                'wishlist_count' => $user->wishlists()->count(),
                'rma_count' => $user->rmaRequests()->count(),
                'loyalty_points' => $user->loyalty_points,
            ],
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
        ]);

        $request->user()->update($validated);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function storeAddress(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:50'],
            'recipient_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'province' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:100'],
            'postal_code' => ['required', 'string', 'max:15'],
            'street_address' => ['required', 'string', 'max:500'],
            'courier_note' => ['nullable', 'string', 'max:255'],
            'is_default' => ['boolean'],
        ]);

        $user = $request->user();
        $isFirst = $user->addresses()->count() === 0;
        $makeDefault = $isFirst || (bool) ($validated['is_default'] ?? false);

        if ($makeDefault) {
            $user->addresses()->update(['is_default' => false]);
        }

        $user->addresses()->create([
            ...$validated,
            'is_default' => $makeDefault,
        ]);

        return back()->with('success', 'Alamat pengiriman baru berhasil disimpan.');
    }

    public function setDefaultAddress(Request $request, UserAddress $address): RedirectResponse
    {
        abort_unless($address->user_id === $request->user()->id, 403);

        $request->user()->addresses()->update(['is_default' => false]);
        $address->update(['is_default' => true]);

        return back()->with('success', 'Alamat utama diperbarui.');
    }

    public function destroyAddress(Request $request, UserAddress $address): RedirectResponse
    {
        abort_unless($address->user_id === $request->user()->id, 403);

        $address->delete();

        return back()->with('info', 'Alamat dihapus.');
    }

    public function wishlist(Request $request): Response
    {
        $products = Product::active()
            ->whereHas('wishlists', fn ($q) => $q->where('user_id', $request->user()->id))
            ->with(['category', 'brand', 'primaryImage', 'variants.activeFlashSaleItem', 'specifications'])
            ->get()
            ->map(fn (Product $p): array => ProductPresenter::card($p))
            ->all();

        return Inertia::render('Account/Wishlist', [
            'products' => $products,
        ]);
    }

    public function toggleWishlist(Request $request, Product $product): RedirectResponse
    {
        $existing = Wishlist::where('user_id', $request->user()->id)
            ->where('product_id', $product->id)
            ->first();

        if ($existing) {
            $existing->delete();

            return back()->with('info', "{$product->name} dihapus dari wishlist.");
        }

        Wishlist::create([
            'user_id' => $request->user()->id,
            'product_id' => $product->id,
        ]);

        return back()->with('success', "{$product->name} disimpan ke wishlist.");
    }
}
