<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use Database\Seeders\ElectronicsCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartCheckoutAndPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ElectronicsCatalogSeeder::class);
    }

    public function test_guest_cart_merges_upon_login_and_applies_voucher(): void
    {
        $variant = ProductVariant::where('sku', 'KEY-Q1P-BLK-BANANA')->firstOrFail();

        $this->withSession(['guest_cart_token' => 'guest-test-session'])
            ->post(route('cart.items.store'), [
                'product_variant_id' => $variant->id,
                'quantity' => 1,
            ])->assertRedirect();

        $this->withSession(['guest_cart_token' => 'guest-test-session'])
            ->post(route('login.store'), [
                'email' => 'budi@voltara.id',
                'password' => 'password',
            ])->assertRedirect(route('home'));

        $this->post(route('cart.voucher.apply'), [
            'voucher_code' => 'VOLTARA10',
        ])->assertRedirect();

        $customer = User::where('email', 'budi@voltara.id')->firstOrFail();
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $customer->cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);
        $this->assertNotNull($customer->cart->fresh()->voucher_id);
    }

    public function test_checkout_reserves_stock_and_settlement_simulator_completes_payment(): void
    {
        $customer = User::where('email', 'budi@voltara.id')->firstOrFail();
        $address = $customer->addresses()->firstOrFail();
        $variant = ProductVariant::where('sku', 'ANK-A1340-250W')->firstOrFail();
        $initialStock = $variant->stock;

        $this->actingAs($customer);

        $this->post(route('cart.items.store'), [
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ])->assertRedirect();

        $this->post(route('checkout.store'), [
            'address_id' => $address->id,
            'shipping_code' => 'jne_reg',
            'shipping_insurance' => true,
            'payment_method' => PaymentMethod::VirtualAccountBca->value,
        ])->assertRedirect();

        $order = Order::where('user_id', $customer->id)->latest('id')->firstOrFail();
        $this->assertEquals(OrderStatus::PendingPayment, $order->status);
        $this->assertEquals(PaymentStatus::Pending, $order->payment_status);

        $variant->refresh();
        $this->assertEquals($initialStock, $variant->stock);
        $this->assertEquals(2, $variant->reserved_stock);

        $this->post(route('payment.simulate', $order), [
            'action' => 'success',
        ])->assertRedirect(route('orders.show', $order));

        $order->refresh();
        $variant->refresh();

        $this->assertEquals(OrderStatus::Paid, $order->status);
        $this->assertEquals(PaymentStatus::Paid, $order->payment_status);
        $this->assertEquals($initialStock - 2, $variant->stock);
        $this->assertEquals(0, $variant->reserved_stock);
        $this->assertDatabaseHas('payment_webhook_logs', [
            'order_number' => $order->order_number,
            'event_type' => 'payment.settlement',
        ]);
    }

    public function test_payment_failure_simulation_releases_reserved_stock(): void
    {
        $customer = User::where('email', 'budi@voltara.id')->firstOrFail();
        $address = $customer->addresses()->firstOrFail();
        $variant = ProductVariant::where('sku', 'LOG-GPXS2-BLK')->firstOrFail();
        $initialStock = $variant->stock;

        $this->actingAs($customer);

        $this->post(route('cart.items.store'), [
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $this->post(route('checkout.store'), [
            'address_id' => $address->id,
            'shipping_code' => 'jne_reg',
            'shipping_insurance' => false,
            'payment_method' => PaymentMethod::Qris->value,
        ]);

        $order = Order::where('user_id', $customer->id)->latest('id')->firstOrFail();

        $this->post(route('payment.simulate', $order), [
            'action' => 'failed',
        ])->assertRedirect(route('orders.show', $order));

        $order->refresh();
        $variant->refresh();

        $this->assertEquals(OrderStatus::Cancelled, $order->status);
        $this->assertEquals(PaymentStatus::Failed, $order->payment_status);
        $this->assertEquals($initialStock, $variant->stock);
        $this->assertEquals(0, $variant->reserved_stock);
    }
}
