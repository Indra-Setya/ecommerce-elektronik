<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\PromotionController as AdminPromotionController;
use App\Http\Controllers\Admin\SupportController as AdminSupportController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CompareController;
use App\Http\Controllers\Customer\AccountController;
use App\Http\Controllers\Customer\OrderController as CustomerOrderController;
use App\Http\Controllers\Customer\RmaController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

// Storefront Public Routes
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/products', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/products/{product:slug}', [CatalogController::class, 'show'])->name('catalog.show');

// Compare Specs
Route::get('/compare', [CompareController::class, 'index'])->name('compare.index');
Route::post('/compare/toggle/{product}', [CompareController::class, 'toggle'])->name('compare.toggle');
Route::post('/compare/clear', [CompareController::class, 'clear'])->name('compare.clear');

// Shopping Cart (Guest + Authenticated)
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/items', [CartController::class, 'store'])->name('cart.items.store');
Route::post('/cart/bundles/{bundle}', [CartController::class, 'storeBundle'])->name('cart.bundles.store');
Route::patch('/cart/items/{cartItem}', [CartController::class, 'update'])->name('cart.items.update');
Route::delete('/cart/items/{cartItem}', [CartController::class, 'destroy'])->name('cart.items.destroy');
Route::post('/cart/voucher', [CartController::class, 'applyVoucher'])->name('cart.voucher.apply');
Route::delete('/cart/voucher', [CartController::class, 'removeVoucher'])->name('cart.voucher.remove');

// Authentication
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Authenticated Customer Routes
Route::middleware('auth')->group(function (): void {
    // Product Engagement
    Route::post('/products/{product}/reviews', [CatalogController::class, 'storeReview'])->name('products.reviews.store');
    Route::post('/products/{product}/questions', [CatalogController::class, 'storeQuestion'])->name('products.questions.store');

    // Checkout & Payment Simulator
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout/shipping-quotes', [CheckoutController::class, 'shippingQuotes'])->name('checkout.shipping-quotes');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

    Route::get('/payment/{order}', [PaymentController::class, 'show'])->name('payment.show');
    Route::post('/payment/{order}/simulate', [PaymentController::class, 'simulate'])->name('payment.simulate');

    // Customer Portal
    Route::get('/account', [AccountController::class, 'index'])->name('account.index');
    Route::patch('/account/profile', [AccountController::class, 'updateProfile'])->name('account.profile.update');
    Route::post('/account/addresses', [AccountController::class, 'storeAddress'])->name('account.addresses.store');
    Route::patch('/account/addresses/{address}/default', [AccountController::class, 'setDefaultAddress'])->name('account.addresses.default');
    Route::delete('/account/addresses/{address}', [AccountController::class, 'destroyAddress'])->name('account.addresses.destroy');

    Route::get('/wishlist', [AccountController::class, 'wishlist'])->name('wishlist.index');
    Route::post('/wishlist/toggle/{product}', [AccountController::class, 'toggleWishlist'])->name('wishlist.toggle');

    Route::get('/orders', [CustomerOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [CustomerOrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/confirm-received', [CustomerOrderController::class, 'confirmReceived'])->name('orders.confirm');
    Route::get('/orders/{order}/invoice', [CustomerOrderController::class, 'invoice'])->name('orders.invoice');

    Route::get('/warranty-rma', [RmaController::class, 'index'])->name('rma.index');
    Route::post('/warranty-rma', [RmaController::class, 'store'])->name('rma.store');
});

// Admin & Operations Dashboard
Route::prefix('admin')->name('admin.')->middleware(['auth', 'staff'])->group(function (): void {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::get('/products', [AdminProductController::class, 'index'])->name('products.index');
    Route::post('/products', [AdminProductController::class, 'store'])->name('products.store');
    Route::patch('/products/{product}/toggle', [AdminProductController::class, 'toggleActive'])->name('products.toggle');
    Route::patch('/variants/{variant}/stock', [AdminProductController::class, 'adjustStock'])->name('variants.stock');

    Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::patch('/orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.status');
    Route::patch('/order-items/{orderItem}/serials', [AdminOrderController::class, 'updateSerialNumbers'])->name('order-items.serials');

    Route::get('/promotions', [AdminPromotionController::class, 'index'])->name('promotions.index');
    Route::post('/vouchers', [AdminPromotionController::class, 'storeVoucher'])->name('vouchers.store');
    Route::patch('/vouchers/{voucher}/toggle', [AdminPromotionController::class, 'toggleVoucher'])->name('vouchers.toggle');
    Route::post('/categories', [AdminPromotionController::class, 'storeCategory'])->name('categories.store');
    Route::post('/brands', [AdminPromotionController::class, 'storeBrand'])->name('brands.store');

    Route::get('/support', [AdminSupportController::class, 'index'])->name('support.index');
    Route::patch('/rma/{rma}', [AdminSupportController::class, 'updateRma'])->name('rma.update');
    Route::patch('/questions/{question}/answer', [AdminSupportController::class, 'answerQuestion'])->name('questions.answer');
});
