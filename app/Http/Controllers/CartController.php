<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductBundle;
use App\Models\ProductVariant;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cartService) {}

    private function resolveRequestCart(Request $request): Cart
    {
        if (! $request->user()) {
            if (! $request->session()->has('guest_cart_token')) {
                $request->session()->put('guest_cart_token', $request->session()->getId());
            }
            $token = (string) $request->session()->get('guest_cart_token');

            return $this->cartService->resolveCart(null, $token);
        }

        return $this->cartService->resolveCart($request->user(), $request->session()->getId());
    }

    public function index(Request $request): Response
    {
        $cart = $this->resolveRequestCart($request);

        return Inertia::render('Cart/Index', [
            'cart' => $this->cartService->getCartPayload($cart),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        $variant = ProductVariant::with('product')->findOrFail($validated['product_variant_id']);
        $cart = $this->resolveRequestCart($request);
        $this->cartService->addItem($cart, $variant, (int) $validated['quantity']);

        return back()->with('success', "{$variant->product->name} ditambahkan ke keranjang.");
    }

    public function storeBundle(Request $request, ProductBundle $bundle): RedirectResponse
    {
        abort_unless($bundle->is_active, 404);
        $bundle->load('items.variant.product');

        $cart = $this->resolveRequestCart($request);

        foreach ($bundle->items as $bundleItem) {
            if ($bundleItem->variant) {
                $this->cartService->addItem($cart, $bundleItem->variant, $bundleItem->quantity);
            }
        }

        return redirect()->route('cart.index')->with('success', "Paket bundle {$bundle->name} dimasukkan ke keranjang.");
    }

    public function update(Request $request, CartItem $cartItem): RedirectResponse
    {
        $cart = $this->resolveRequestCart($request);
        abort_unless($cartItem->cart_id === $cart->id, 403);

        $validated = $request->validate([
            'quantity' => ['sometimes', 'integer', 'min:0', 'max:50'],
            'is_selected' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('is_selected', $validated)) {
            $cartItem->update(['is_selected' => (bool) $validated['is_selected']]);
        }

        if (array_key_exists('quantity', $validated)) {
            $this->cartService->updateItemQuantity($cartItem, (int) $validated['quantity']);
        }

        return back();
    }

    public function destroy(Request $request, CartItem $cartItem): RedirectResponse
    {
        $cart = $this->resolveRequestCart($request);
        abort_unless($cartItem->cart_id === $cart->id, 403);

        $cartItem->delete();

        return back()->with('info', 'Produk dihapus dari keranjang.');
    }

    public function applyVoucher(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'voucher_code' => ['required', 'string', 'max:40'],
        ]);

        $cart = $this->resolveRequestCart($request);
        $voucher = $this->cartService->applyVoucher($cart, $validated['voucher_code']);

        return back()->with('success', "Voucher {$voucher->code} ({$voucher->name}) berhasil diterapkan.");
    }

    public function removeVoucher(Request $request): RedirectResponse
    {
        $cart = $this->resolveRequestCart($request);
        $cart->update(['voucher_id' => null]);

        return back()->with('info', 'Voucher dilepas dari keranjang.');
    }
}
