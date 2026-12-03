<?php

namespace App\Http\Middleware;

use App\Models\Category;
use App\Services\CartService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $cartService = app(CartService::class);
        $cartSummary = ['count' => 0, 'subtotal' => 0];

        if ($request->hasSession()) {
            $token = (string) $request->session()->get('guest_cart_token', $request->session()->getId());
            $cart = $cartService->findCart($user, $token);
            if ($cart) {
                $cartPayload = $cartService->getCartPayload($cart);
                $cartSummary = [
                    'count' => $cartPayload['total_count'],
                    'subtotal' => $cartPayload['subtotal'],
                ];
            }
        }

        return [
            ...parent::share($request),
            'appName' => config('app.name', 'Voltara Electronics'),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'role' => $user->role->value,
                    'is_staff_or_admin' => $user->isStaffOrAdmin(),
                    'loyalty_points' => $user->loyalty_points,
                ] : null,
            ],
            'cartSummary' => $cartSummary,
            'wishlistIds' => $user
                ? $user->wishlists()->pluck('product_id')->all()
                : [],
            'compareIds' => $request->hasSession()
                ? array_values(array_map('intval', $request->session()->get('compare_ids', [])))
                : [],
            'navCategories' => Category::active()
                ->orderBy('sort_order')
                ->get(['id', 'name', 'slug', 'icon']),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'info' => fn () => $request->session()->get('info'),
            ],
        ];
    }
}
