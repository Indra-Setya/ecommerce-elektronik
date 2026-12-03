<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Models\UserAddress;
use App\Services\CartService;
use App\Services\OrderCheckoutService;
use App\Services\ShippingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly ShippingService $shippingService,
        private readonly OrderCheckoutService $checkoutService,
    ) {}

    public function index(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        $cart = $this->cartService->resolveCart($user, $request->session()->getId());
        $cartPayload = $this->cartService->getCartPayload($cart);

        if ($cartPayload['selected_count'] === 0) {
            return redirect()->route('cart.index')->with('error', 'Pilih minimal satu produk di keranjang untuk melanjutkan checkout.');
        }

        $addresses = $user->addresses()->orderByDesc('is_default')->latest()->get();
        $defaultAddress = $addresses->first();

        $shippingOptions = $defaultAddress
            ? $this->shippingService->calculateOptions(
                $defaultAddress->province,
                $defaultAddress->city,
                $cartPayload['selected_weight_grams'],
                $cartPayload['selected_subtotal'],
            )
            : [];

        $paymentMethods = collect(PaymentMethod::cases())->map(fn (PaymentMethod $m): array => [
            'value' => $m->value,
            'label' => $m->label(),
            'fee' => $m->feeAmount(),
            'supports_installment' => $m === PaymentMethod::CreditCardInstallment,
        ])->all();

        return Inertia::render('Checkout/Index', [
            'cart' => $cartPayload,
            'addresses' => $addresses,
            'shippingOptions' => $shippingOptions,
            'paymentMethods' => $paymentMethods,
        ]);
    }

    public function shippingQuotes(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'address_id' => ['required', 'integer', 'exists:user_addresses,id'],
        ]);

        $address = UserAddress::findOrFail($validated['address_id']);
        abort_unless($address->user_id === $request->user()->id, 403);

        $cart = $this->cartService->resolveCart($request->user(), $request->session()->getId());
        $cartPayload = $this->cartService->getCartPayload($cart);

        $options = $this->shippingService->calculateOptions(
            $address->province,
            $address->city,
            $cartPayload['selected_weight_grams'],
            $cartPayload['selected_subtotal'],
        );

        return response()->json(['shippingOptions' => $options]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'address_id' => ['required', 'integer', 'exists:user_addresses,id'],
            'shipping_code' => ['required', 'string', 'max:40'],
            'shipping_insurance' => ['boolean'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'installment_months' => ['nullable', 'integer', 'in:3,6,12'],
            'customer_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $user = $request->user();
        $address = UserAddress::findOrFail($validated['address_id']);
        abort_unless($address->user_id === $user->id, 403);

        $cart = $this->cartService->resolveCart($user, $request->session()->getId());

        $order = $this->checkoutService->placeOrder($user, $cart, $address, [
            'shipping_code' => $validated['shipping_code'],
            'shipping_insurance' => (bool) ($validated['shipping_insurance'] ?? false),
            'payment_method' => $validated['payment_method'],
            'installment_months' => $validated['installment_months'] ?? null,
            'customer_notes' => $validated['customer_notes'] ?? null,
        ]);

        return redirect()->route('payment.show', ['order' => $order->id])
            ->with('success', "Pesanan {$order->order_number} berhasil dibuat. Silakan selesaikan pembayaran.");
    }
}
