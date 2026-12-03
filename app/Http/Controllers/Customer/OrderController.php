<?php

namespace App\Http\Controllers\Customer;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        $statusFilter = (string) $request->string('status', '');

        $orders = $request->user()->orders()
            ->with(['items.product.primaryImage', 'latestPaymentTransaction'])
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Order $order): array => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $order->status->value,
                'status_label' => $order->status->label(),
                'payment_status' => $order->payment_status->value,
                'payment_status_label' => $order->payment_status->label(),
                'payment_method_label' => $order->payment_method->label(),
                'shipping_courier' => $order->shipping_courier,
                'tracking_number' => $order->tracking_number,
                'total_amount' => $order->total_amount,
                'created_at' => $order->created_at->translatedFormat('d M Y H:i'),
                'items' => $order->items->map(fn ($item): array => [
                    'id' => $item->id,
                    'product_name' => $item->product_name,
                    'variant_name' => $item->variant_name,
                    'quantity' => $item->quantity,
                    'subtotal' => $item->subtotal,
                    'image_url' => $item->product?->primaryImage?->url ?? '/images/products/laptop.svg',
                ])->all(),
            ]);

        return Inertia::render('Orders/Index', [
            'orders' => $orders,
            'statusFilter' => $statusFilter,
            'statusOptions' => collect(OrderStatus::cases())->map(fn (OrderStatus $s): array => [
                'value' => $s->value,
                'label' => $s->label(),
            ])->all(),
        ]);
    }

    public function show(Request $request, Order $order): Response
    {
        abort_unless($order->user_id === $request->user()->id || $request->user()->isStaffOrAdmin(), 403);

        $order->load(['items.product.primaryImage', 'statusHistories', 'latestPaymentTransaction', 'rmaRequests']);

        return Inertia::render('Orders/Show', [
            'order' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $order->status->value,
                'status_label' => $order->status->label(),
                'payment_status' => $order->payment_status->value,
                'payment_status_label' => $order->payment_status->label(),
                'payment_method_label' => $order->payment_method->label(),
                'installment_months' => $order->installment_months,
                'shipping_courier' => $order->shipping_courier,
                'shipping_service' => $order->shipping_service,
                'shipping_etd' => $order->shipping_etd,
                'shipping_insurance' => $order->shipping_insurance,
                'insurance_fee' => $order->insurance_fee,
                'tracking_number' => $order->tracking_number,
                'subtotal' => $order->subtotal,
                'discount_amount' => $order->discount_amount,
                'voucher_code' => $order->voucher_code,
                'shipping_cost' => $order->shipping_cost,
                'payment_fee' => $order->payment_fee,
                'total_amount' => $order->total_amount,
                'shipping_address' => $order->shipping_address,
                'customer_notes' => $order->customer_notes,
                'created_at' => $order->created_at->translatedFormat('d M Y H:i'),
                'paid_at' => $order->paid_at?->translatedFormat('d M Y H:i'),
                'shipped_at' => $order->shipped_at?->translatedFormat('d M Y H:i'),
                'completed_at' => $order->completed_at?->translatedFormat('d M Y H:i'),
                'items' => $order->items->map(fn ($item): array => [
                    'id' => $item->id,
                    'product_id' => $item->product_id,
                    'product_slug' => $item->product?->slug,
                    'product_name' => $item->product_name,
                    'variant_name' => $item->variant_name,
                    'sku' => $item->sku,
                    'unit_price' => $item->unit_price,
                    'quantity' => $item->quantity,
                    'subtotal' => $item->subtotal,
                    'warranty_months' => $item->warranty_months,
                    'warranty_expires_at' => $item->warranty_expires_at?->translatedFormat('d M Y'),
                    'serial_numbers' => $item->serial_numbers ?? [],
                    'image_url' => $item->product?->primaryImage?->url ?? '/images/products/laptop.svg',
                ])->all(),
                'histories' => $order->statusHistories->map(fn ($h): array => [
                    'id' => $h->id,
                    'status' => $h->status->value,
                    'title' => $h->title,
                    'description' => $h->description,
                    'created_at' => $h->created_at->translatedFormat('d M Y H:i'),
                ])->all(),
                'rmas' => $order->rmaRequests->map(fn ($r): array => [
                    'id' => $r->id,
                    'rma_number' => $r->rma_number,
                    'status' => $r->status->value,
                    'status_label' => $r->status->label(),
                    'issue_category' => $r->issue_category,
                    'resolution_type' => $r->resolution_type,
                    'created_at' => $r->created_at->translatedFormat('d M Y'),
                ])->all(),
            ],
        ]);
    }

    public function confirmReceived(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        if (! in_array($order->status, [OrderStatus::Shipped, OrderStatus::Delivered], true)) {
            return back()->with('error', 'Pesanan belum berstatus dikirim.');
        }

        $order->update([
            'status' => OrderStatus::Completed,
            'completed_at' => now(),
        ]);

        OrderStatusHistory::create([
            'order_id' => $order->id,
            'user_id' => $request->user()->id,
            'status' => OrderStatus::Completed,
            'title' => 'Pesanan Dikonfirmasi Diterima',
            'description' => 'Pembeli mengonfirmasi barang telah diterima dengan baik.',
            'created_at' => now(),
        ]);

        return back()->with('success', 'Pesanan selesai! Anda sekarang dapat memberikan ulasan produk atau mengajukan klaim garansi jika diperlukan.');
    }

    public function invoice(Request $request, Order $order): Response
    {
        abort_unless($order->user_id === $request->user()->id || $request->user()->isStaffOrAdmin(), 403);
        $order->load('items', 'user');

        return Inertia::render('Orders/Invoice', [
            'order' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'status_label' => $order->status->label(),
                'payment_status_label' => $order->payment_status->label(),
                'payment_method_label' => $order->payment_method->label(),
                'shipping_courier' => $order->shipping_courier,
                'shipping_service' => $order->shipping_service,
                'tracking_number' => $order->tracking_number,
                'subtotal' => $order->subtotal,
                'discount_amount' => $order->discount_amount,
                'shipping_cost' => $order->shipping_cost,
                'insurance_fee' => $order->insurance_fee,
                'payment_fee' => $order->payment_fee,
                'total_amount' => $order->total_amount,
                'shipping_address' => $order->shipping_address,
                'customer_name' => $order->user->name,
                'customer_email' => $order->user->email,
                'created_at' => $order->created_at->translatedFormat('d F Y H:i'),
                'paid_at' => $order->paid_at?->translatedFormat('d F Y H:i'),
                'items' => $order->items->map(fn ($i): array => [
                    'product_name' => $i->product_name,
                    'variant_name' => $i->variant_name,
                    'sku' => $i->sku,
                    'unit_price' => $i->unit_price,
                    'quantity' => $i->quantity,
                    'subtotal' => $i->subtotal,
                    'warranty_months' => $i->warranty_months,
                    'serial_numbers' => $i->serial_numbers ?? [],
                ])->all(),
            ],
        ]);
    }
}
