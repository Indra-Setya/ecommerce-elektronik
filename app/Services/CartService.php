<?php

namespace App\Services;

use App\Enums\DiscountType;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartService
{
    public function findCart(?User $user, string $sessionToken): ?Cart
    {
        if ($user) {
            return Cart::where('user_id', $user->id)->first();
        }

        if ($sessionToken === '') {
            return null;
        }

        return Cart::where('session_token', $sessionToken)->whereNull('user_id')->first();
    }

    public function resolveCart(?User $user, string $sessionToken): Cart
    {
        if ($user) {
            return Cart::firstOrCreate(['user_id' => $user->id]);
        }

        return Cart::firstOrCreate(['session_token' => $sessionToken, 'user_id' => null]);
    }

    public function mergeGuestCart(User $user, string $sessionToken): void
    {
        $guestCart = Cart::with('items')->where('session_token', $sessionToken)->whereNull('user_id')->first();
        if (! $guestCart) {
            return;
        }

        $userCart = Cart::firstOrCreate(['user_id' => $user->id]);

        DB::transaction(function () use ($guestCart, $userCart): void {
            foreach ($guestCart->items as $guestItem) {
                $existing = $userCart->items()
                    ->where('product_variant_id', $guestItem->product_variant_id)
                    ->first();

                if ($existing) {
                    $existing->increment('quantity', $guestItem->quantity);
                } else {
                    $userCart->items()->create([
                        'product_variant_id' => $guestItem->product_variant_id,
                        'quantity' => $guestItem->quantity,
                        'is_selected' => $guestItem->is_selected,
                    ]);
                }
            }

            if (! $userCart->voucher_id && $guestCart->voucher_id) {
                $userCart->update(['voucher_id' => $guestCart->voucher_id]);
            }

            $guestCart->delete();
        });
    }

    public function addItem(Cart $cart, ProductVariant $variant, int $quantity = 1): CartItem
    {
        if (! $variant->is_active || ! $variant->product->is_active) {
            throw ValidationException::withMessages([
                'variant' => 'Produk atau varian sedang tidak tersedia.',
            ]);
        }

        $available = $variant->availableStock();
        $item = $cart->items()->where('product_variant_id', $variant->id)->first();
        $nextQty = ($item?->quantity ?? 0) + $quantity;

        if ($nextQty > $available) {
            throw ValidationException::withMessages([
                'quantity' => "Stok tersedia untuk {$variant->name} hanya {$available} unit.",
            ]);
        }

        if ($item) {
            $item->update([
                'quantity' => $nextQty,
                'is_selected' => true,
            ]);

            return $item->fresh();
        }

        return $cart->items()->create([
            'product_variant_id' => $variant->id,
            'quantity' => $quantity,
            'is_selected' => true,
        ]);
    }

    public function updateItemQuantity(CartItem $item, int $quantity): void
    {
        $available = $item->variant->availableStock();
        if ($quantity > $available) {
            throw ValidationException::withMessages([
                'quantity' => "Stok maksimal yang tersedia adalah {$available} unit.",
            ]);
        }

        if ($quantity <= 0) {
            $item->delete();

            return;
        }

        $item->update(['quantity' => $quantity]);
    }

    public function applyVoucher(Cart $cart, string $code): Voucher
    {
        $voucher = Voucher::whereRaw('UPPER(code) = ?', [strtoupper(trim($code))])->first();

        if (! $voucher || ! $voucher->isValidNow()) {
            throw ValidationException::withMessages([
                'voucher_code' => 'Kode voucher tidak ditemukan atau sudah tidak berlaku.',
            ]);
        }

        $payload = $this->getCartPayload($cart);
        $eligibleSubtotal = $this->calculateEligibleSubtotal($cart, $voucher);

        if ($eligibleSubtotal < $voucher->min_purchase_amount) {
            $minFormatted = 'Rp '.number_format($voucher->min_purchase_amount, 0, ',', '.');
            throw ValidationException::withMessages([
                'voucher_code' => "Minimal belanja untuk voucher ini adalah {$minFormatted}.",
            ]);
        }

        if ($payload['selected_count'] === 0) {
            throw ValidationException::withMessages([
                'voucher_code' => 'Pilih minimal satu produk di keranjang sebelum memakai voucher.',
            ]);
        }

        $cart->update(['voucher_id' => $voucher->id]);

        return $voucher;
    }

    public function calculateEligibleSubtotal(Cart $cart, Voucher $voucher): int
    {
        $cart->loadMissing('items.variant.product', 'items.variant.activeFlashSaleItem');

        $subtotal = 0;
        foreach ($cart->items as $item) {
            if (! $item->is_selected) {
                continue;
            }
            if ($voucher->applicable_category_id && $item->variant->product->category_id !== $voucher->applicable_category_id) {
                continue;
            }
            $subtotal += $item->variant->effectivePrice() * $item->quantity;
        }

        return $subtotal;
    }

    /**
     * @return array<string, mixed>
     */
    public function getCartPayload(Cart $cart): array
    {
        $cart->load([
            'voucher',
            'items.variant.product.primaryImage',
            'items.variant.product.brand',
            'items.variant.product.category',
            'items.variant.activeFlashSaleItem',
        ]);

        $items = [];
        $subtotal = 0;
        $selectedSubtotal = 0;
        $selectedCount = 0;
        $totalCount = 0;
        $selectedWeightGrams = 0;

        foreach ($cart->items as $item) {
            $variant = $item->variant;
            $product = $variant->product;
            $unitPrice = $variant->effectivePrice();
            $lineTotal = $unitPrice * $item->quantity;
            $availableStock = $variant->availableStock();
            $weight = ($variant->weight_grams ?? $product->weight_grams) * $item->quantity;

            $subtotal += $lineTotal;
            $totalCount += $item->quantity;

            if ($item->is_selected) {
                $selectedSubtotal += $lineTotal;
                $selectedCount += $item->quantity;
                $selectedWeightGrams += $weight;
            }

            $items[] = [
                'id' => $item->id,
                'product_variant_id' => $variant->id,
                'product_id' => $product->id,
                'product_name' => $product->name,
                'product_slug' => $product->slug,
                'brand_name' => $product->brand->name,
                'category_name' => $product->category->name,
                'variant_name' => $variant->name,
                'sku' => $variant->sku,
                'image_url' => $product->primaryImage?->url ?? '/images/products/laptop.svg',
                'unit_price' => $unitPrice,
                'original_price' => $variant->price,
                'compare_at_price' => $variant->compare_at_price,
                'is_flash_sale' => $variant->activeFlashSaleItem !== null,
                'quantity' => $item->quantity,
                'line_total' => $lineTotal,
                'available_stock' => $availableStock,
                'is_selected' => $item->is_selected,
                'weight_grams' => $variant->weight_grams ?? $product->weight_grams,
                'warranty_months' => $product->warranty_months,
            ];
        }

        $discountAmount = 0;
        $voucherData = null;

        if ($cart->voucher && $cart->voucher->isValidNow()) {
            $eligible = $this->calculateEligibleSubtotal($cart, $cart->voucher);
            if ($cart->voucher->discount_type !== DiscountType::FreeShipping) {
                $discountAmount = $cart->voucher->calculateDiscount($eligible);
            }
            $voucherData = [
                'id' => $cart->voucher->id,
                'code' => $cart->voucher->code,
                'name' => $cart->voucher->name,
                'discount_type' => $cart->voucher->discount_type->value,
                'discount_value' => $cart->voucher->discount_value,
                'min_purchase_amount' => $cart->voucher->min_purchase_amount,
            ];
        }

        return [
            'id' => $cart->id,
            'items' => $items,
            'total_count' => $totalCount,
            'selected_count' => $selectedCount,
            'subtotal' => $subtotal,
            'selected_subtotal' => $selectedSubtotal,
            'discount_amount' => $discountAmount,
            'estimated_total' => max(0, $selectedSubtotal - $discountAmount),
            'selected_weight_grams' => $selectedWeightGrams,
            'voucher' => $voucherData,
        ];
    }
}
