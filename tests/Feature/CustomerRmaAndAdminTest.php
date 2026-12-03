<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\RmaStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\RmaRequest;
use App\Models\User;
use Database\Seeders\ElectronicsCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerRmaAndAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ElectronicsCatalogSeeder::class);
    }

    public function test_customer_cannot_access_admin_panel(): void
    {
        $customer = User::where('email', 'budi@voltara.id')->firstOrFail();

        $this->actingAs($customer)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_customer_can_submit_verified_review_and_rma_claim_for_completed_order(): void
    {
        $customer = User::where('email', 'budi@voltara.id')->firstOrFail();
        $completedOrder = Order::where('user_id', $customer->id)
            ->where('status', OrderStatus::Completed->value)
            ->firstOrFail();
        $orderItem = $completedOrder->items()->firstOrFail();
        $product = Product::findOrFail($orderItem->product_id);

        $this->actingAs($customer);

        $this->post(route('products.reviews.store', $product), [
            'rating' => 5,
            'title' => 'ANC sangat senyap untuk kerja',
            'comment' => 'Sudah dipakai sebulan untuk meeting dan perjalanan pesawat, kualitas sangat memuaskan.',
        ])->assertRedirect();

        $this->assertDatabaseHas('product_reviews', [
            'product_id' => $product->id,
            'user_id' => $customer->id,
            'title' => 'ANC sangat senyap untuk kerja',
        ]);

        $this->post(route('rma.store'), [
            'order_item_id' => $orderItem->id,
            'serial_number' => 'SNY-XM5-ID-99482100',
            'issue_category' => 'Audio / ANC',
            'resolution_type' => 'repair',
            'description' => 'Terdapat suara berdengung ringan di sisi kiri saat mode ANC aktif.',
        ])->assertRedirect();

        $this->assertDatabaseHas('rma_requests', [
            'order_item_id' => $orderItem->id,
            'user_id' => $customer->id,
            'status' => RmaStatus::Submitted->value,
        ]);
    }

    public function test_admin_can_create_product_adjust_stock_and_manage_orders_and_rma(): void
    {
        $admin = User::where('email', 'admin@voltara.id')->firstOrFail();
        $category = Category::firstOrFail();
        $brand = Brand::firstOrFail();

        $this->actingAs($admin);

        $this->get(route('admin.dashboard'))->assertOk();

        $this->post(route('admin.products.store'), [
            'name' => 'Sony Alpha A7C II Mirrorless',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'sku_prefix' => 'SNY-A7C2',
            'short_description' => 'Kamera full-frame ringkas 33MP dengan AI Autofocus.',
            'description' => 'Kamera hybrid ringkas untuk foto dan video 4K60p 10-bit.',
            'warranty_months' => 12,
            'warranty_type' => 'Garansi Resmi Sony Indonesia',
            'weight_grams' => 950,
            'image_url' => '/images/products/camera.svg',
            'is_featured' => true,
            'variant_name' => 'Body Only Black',
            'variant_sku' => 'SNY-A7C2-BODY-BLK',
            'price' => 31999000,
            'cost_price' => 27500000,
            'stock' => 6,
            'spec_key' => 'Sensor',
            'spec_value' => '33MP Full-Frame Exmor R CMOS',
        ])->assertRedirect();

        $variant = ProductVariant::where('sku', 'SNY-A7C2-BODY-BLK')->firstOrFail();
        $this->assertEquals(6, $variant->stock);

        $this->patch(route('admin.variants.stock', $variant), [
            'delta' => 4,
            'price' => 31499000,
            'notes' => 'Restock dari distributor',
        ])->assertRedirect();

        $variant->refresh();
        $this->assertEquals(10, $variant->stock);
        $this->assertEquals(31499000, $variant->price);

        $rma = RmaRequest::firstOrFail();
        $this->patch(route('admin.rma.update', $rma), [
            'status' => RmaStatus::Approved->value,
            'admin_notes' => 'Silakan kirim unit ke service center Voltara Jakarta.',
        ])->assertRedirect();

        $this->assertEquals(RmaStatus::Approved, $rma->fresh()->status);
    }
}
