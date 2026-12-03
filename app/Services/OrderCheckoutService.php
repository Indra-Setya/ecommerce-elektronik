<?php

namespace App\Services;

use App\Enums\DiscountType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\PaymentTransaction;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderCheckoutService
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly ShippingService $shippingService,
    ) {}

    /**
     * @param  array{shipping_code: string, shipping_insurance: bool, payment_method: string, installment_months?: int|null, customer_notes?: string|null}  $input
     */
    public function placeOrder(User $user, Cart $cart, UserAddress $address, array $input): Order
    {
        return DB::transaction(function () use ($user, $cart, $address, $input): Order {
            $cart->load('voucher', 'items');
            $selectedItems = $cart->items->where('is_selected', true);

            if ($selectedItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => 'Tidak ada produk terpilih di keranjang belanja.',
                ]);
            }

            $variantIds = $selectedItems->pluck('product_variant_id')->all();
            $variants = ProductVariant::with('product', 'activeFlashSaleItem')
                ->whereIn('id', $variantIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $subtotal = 0;
            $totalWeight = 0;
            $preparedLines = [];

            foreach ($selectedItems as $cartItem) {
                $variant = $variants->get($cartItem->product_variant_id);
                if (! $variant || ! $variant->is_active || ! $variant->product->is_active) {
                    throw ValidationException::withMessages([
                        'cart' => 'Salah satu varian produk tidak lagi tersedia.',
                    ]);
                }

                $available = $variant->availableStock();
                if ($cartItem->quantity > $available) {
                    throw ValidationException::withMessages([
                        'cart' => "Stok untuk {$variant->product->name} ({$variant->name}) tidak mencukupi. Tersisa {$available} unit.",
                    ]);
                }

                $unitPrice = $variant->effectivePrice();
                $lineSubtotal = $unitPrice * $cartItem->quantity;
                $subtotal += $lineSubtotal;
                $totalWeight += ($variant->weight_grams ?? $variant->product->weight_grams) * $cartItem->quantity;

                $preparedLines[] = [
                    'cart_item' => $cartItem,
                    'variant' => $variant,
                    'unit_price' => $unitPrice,
                    'subtotal' => $lineSubtotal,
                ];
            }

            $shippingOptions = collect(
                $this->shippingService->calculateOptions($address->province, $address->city, $totalWeight, $subtotal),
            );
            $chosenShipping = $shippingOptions->firstWhere('code', $input['shipping_code']);

            if (! $chosenShipping) {
                throw ValidationException::withMessages([
                    'shipping_code' => 'Opsi pengiriman tidak valid untuk alamat tujuan ini.',
                ]);
            }

            $shippingCost = (int) $chosenShipping['cost'];
            $withInsurance = (bool) ($input['shipping_insurance'] ?? false);
            $insuranceFee = $withInsurance ? (int) $chosenShipping['insurance_fee'] : 0;

            $discountAmount = 0;
            $voucherCode = null;
            $voucherId = null;

            if ($cart->voucher && $cart->voucher->isValidNow()) {
                $voucher = $cart->voucher;
                $eligible = $this->cartService->calculateEligibleSubtotal($cart, $voucher);
                $userUsedCount = Order::where('user_id', $user->id)
                    ->where('voucher_id', $voucher->id)
                    ->whereNotIn('status', [OrderStatus::Cancelled->value, OrderStatus::Refunded->value])
                    ->count();

                if ($eligible >= $voucher->min_purchase_amount && $userUsedCount < $voucher->per_user_limit) {
                    $discountAmount = $voucher->discount_type === DiscountType::FreeShipping
                        ? $voucher->calculateDiscount($eligible, $shippingCost)
                        : $voucher->calculateDiscount($eligible);
                    $voucherId = $voucher->id;
                    $voucherCode = $voucher->code;
                    $voucher->increment('usage_count');
                }
            }

            $paymentMethod = PaymentMethod::from($input['payment_method']);
            $paymentFee = $paymentMethod->feeAmount();
            $installmentMonths = $paymentMethod === PaymentMethod::CreditCardInstallment
                ? ($input['installment_months'] ?? 6)
                : null;

            $totalAmount = max(0, $subtotal + $shippingCost + $insuranceFee + $paymentFee - $discountAmount);
            $orderNumber = 'INV/'.now()->format('Ymd').'/VLT/'.strtoupper(Str::random(6));
            $expiresAt = now()->addHours(24);

            $order = Order::create([
                'order_number' => $orderNumber,
                'user_id' => $user->id,
                'voucher_id' => $voucherId,
                'voucher_code' => $voucherCode,
                'status' => OrderStatus::PendingPayment,
                'payment_status' => PaymentStatus::Pending,
                'payment_method' => $paymentMethod,
                'installment_months' => $installmentMonths,
                'shipping_courier' => $chosenShipping['courier'],
                'shipping_service' => $chosenShipping['service'],
                'shipping_etd' => $chosenShipping['etd'],
                'shipping_insurance' => $withInsurance,
                'insurance_fee' => $insuranceFee,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'shipping_cost' => $shippingCost,
                'payment_fee' => $paymentFee,
                'total_amount' => $totalAmount,
                'shipping_address' => [
                    'label' => $address->label,
                    'recipient_name' => $address->recipient_name,
                    'phone' => $address->phone,
                    'province' => $address->province,
                    'city' => $address->city,
                    'district' => $address->district,
                    'postal_code' => $address->postal_code,
                    'street_address' => $address->street_address,
                    'courier_note' => $address->courier_note,
                ],
                'customer_notes' => $input['customer_notes'] ?? null,
                'expires_at' => $expiresAt,
            ]);

            foreach ($preparedLines as $line) {
                /** @var ProductVariant $variant */
                $variant = $line['variant'];
                $qty = $line['cart_item']->quantity;
                $stockBefore = $variant->stock;

                $variant->increment('reserved_stock', $qty);

                StockMovement::create([
                    'product_variant_id' => $variant->id,
                    'user_id' => $user->id,
                    'type' => 'reserve',
                    'quantity' => $qty,
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockBefore,
                    'reference_type' => Order::class,
                    'reference_id' => $order->id,
                    'notes' => "Reservasi stok untuk pesanan {$order->order_number}",
                ]);

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $variant->product_id,
                    'product_variant_id' => $variant->id,
                    'product_name' => $variant->product->name,
                    'variant_name' => $variant->name,
                    'sku' => $variant->sku,
                    'unit_price' => $line['unit_price'],
                    'cost_price' => $variant->cost_price,
                    'quantity' => $qty,
                    'subtotal' => $line['subtotal'],
                    'warranty_months' => $variant->product->warranty_months,
                ]);

                $line['cart_item']->delete();
            }

            $cart->update(['voucher_id' => null]);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'user_id' => $user->id,
                'status' => OrderStatus::PendingPayment,
                'title' => 'Pesanan Dibuat',
                'description' => "Pesanan dibuat dengan metode {$paymentMethod->label()}. Batas pembayaran 24 jam.",
                'created_at' => now(),
            ]);

            $vaNumber = $paymentMethod->bankPrefix() !== ''
                ? $paymentMethod->bankPrefix().preg_replace('/\D/', '', substr($address->phone, -10)).random_int(10, 99)
                : null;

            $qrisPayload = $paymentMethod === PaymentMethod::Qris
                ? "00020101021226580016ID.VOLTARA.QRIS0118936009140000000001520457325303360540{$totalAmount}5802ID5918VOLTARA ELECTRONIC6007JAKARTA62140110{$order->id}6304ABCD"
                : null;

            $installmentPlan = $installmentMonths
                ? [
                    'months' => $installmentMonths,
                    'monthly_amount' => (int) ceil($totalAmount / $installmentMonths),
                    'interest_rate' => 0,
                ]
                : null;

            PaymentTransaction::create([
                'order_id' => $order->id,
                'transaction_ref' => 'TRX-'.now()->format('YmdHis').'-'.strtoupper(Str::random(5)),
                'payment_method' => $paymentMethod,
                'status' => PaymentStatus::Pending,
                'amount' => $totalAmount,
                'va_number' => $vaNumber,
                'qris_payload' => $qrisPayload,
                'installment_plan' => $installmentPlan,
                'expires_at' => $expiresAt,
            ]);

            return $order->load('items', 'latestPaymentTransaction');
        });
    }
}
