<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        $statusFilter = (string) $request->string('status', '');
        $search = trim((string) $request->string('q', ''));

        $orders = Order::with(['user:id,name,email', 'items'])
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->when($search !== '', function ($q) use ($search): void {
                $term = '%'.strtolower($search).'%';
                $q->whereRaw('LOWER(order_number) LIKE ?', [$term])
                    ->orWhereHas('user', fn ($u) => $u->whereRaw('LOWER(name) LIKE ?', [$term]));
            })
            ->latest()
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Order $o): array => [
                'id' => $o->id,
                'order_number' => $o->order_number,
                'customer_name' => $o->user->name,
                'customer_email' => $o->user->email,
                'status' => $o->status->value,
                'status_label' => $o->status->label(),
                'payment_status' => $o->payment_status->value,
                'payment_status_label' => $o->payment_status->label(),
                'payment_method_label' => $o->payment_method->label(),
                'shipping_courier' => $o->shipping_courier,
                'tracking_number' => $o->tracking_number,
                'total_amount' => $o->total_amount,
                'items_count' => $o->items->sum('quantity'),
                'created_at' => $o->created_at->translatedFormat('d M Y H:i'),
                'items' => $o->items->map(fn (OrderItem $i): array => [
                    'id' => $i->id,
                    'product_name' => $i->product_name,
                    'variant_name' => $i->variant_name,
                    'sku' => $i->sku,
                    'quantity' => $i->quantity,
                    'serial_numbers' => $i->serial_numbers ?? [],
                ])->all(),
            ]);

        return Inertia::render('Admin/Orders/Index', [
            'orders' => $orders,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'statusOptions' => collect(OrderStatus::cases())->map(fn (OrderStatus $s): array => [
                'value' => $s->value,
                'label' => $s->label(),
            ])->all(),
        ]);
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'tracking_number' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $newStatus = OrderStatus::from($validated['status']);

        $updates = [
            'status' => $newStatus,
            'tracking_number' => $validated['tracking_number'] ?: $order->tracking_number,
        ];

        if ($newStatus === OrderStatus::Shipped && ! $order->shipped_at) {
            $updates['shipped_at'] = now();
        }
        if ($newStatus === OrderStatus::Completed && ! $order->completed_at) {
            $updates['completed_at'] = now();
        }

        $order->update($updates);

        OrderStatusHistory::create([
            'order_id' => $order->id,
            'user_id' => $request->user()->id,
            'status' => $newStatus,
            'title' => "Status diperbarui: {$newStatus->label()}",
            'description' => $validated['notes']
                ?: ($updates['tracking_number'] ? "Resi pengiriman: {$updates['tracking_number']}" : 'Diperbarui oleh tim operasional Voltara.'),
            'created_at' => now(),
        ]);

        return back()->with('success', "Status pesanan {$order->order_number} diubah menjadi {$newStatus->label()}.");
    }

    public function updateSerialNumbers(Request $request, OrderItem $orderItem): RedirectResponse
    {
        $validated = $request->validate([
            'serial_numbers' => ['required', 'string', 'max:500'],
        ]);

        $serials = collect(explode(',', $validated['serial_numbers']))
            ->map(fn (string $s): string => strtoupper(trim($s)))
            ->filter()
            ->values()
            ->all();

        $orderItem->update(['serial_numbers' => $serials]);

        return back()->with('success', "Nomor seri untuk {$orderItem->product_name} berhasil dicatat.");
    }
}
