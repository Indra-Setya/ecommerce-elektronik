<?php

namespace App\Http\Controllers\Customer;

use App\Enums\OrderStatus;
use App\Enums\RmaStatus;
use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Models\RmaRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class RmaController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $rmas = $user->rmaRequests()
            ->with(['order:id,order_number', 'orderItem:id,product_name,variant_name,sku'])
            ->latest()
            ->get()
            ->map(fn (RmaRequest $r): array => [
                'id' => $r->id,
                'rma_number' => $r->rma_number,
                'order_number' => $r->order->order_number,
                'product_name' => $r->orderItem->product_name,
                'variant_name' => $r->orderItem->variant_name,
                'serial_number' => $r->serial_number,
                'issue_category' => $r->issue_category,
                'description' => $r->description,
                'resolution_type' => $r->resolution_type,
                'status' => $r->status->value,
                'status_label' => $r->status->label(),
                'admin_notes' => $r->admin_notes,
                'created_at' => $r->created_at->translatedFormat('d M Y H:i'),
            ]);

        $eligibleItems = OrderItem::with('order:id,order_number,status,completed_at')
            ->whereHas('order', fn ($q) => $q->where('user_id', $user->id)->where('status', OrderStatus::Completed->value))
            ->latest()
            ->get()
            ->map(fn (OrderItem $item): array => [
                'id' => $item->id,
                'order_id' => $item->order_id,
                'order_number' => $item->order->order_number,
                'product_name' => $item->product_name,
                'variant_name' => $item->variant_name,
                'serial_numbers' => $item->serial_numbers ?? [],
                'warranty_expires_at' => $item->warranty_expires_at?->translatedFormat('d M Y'),
            ]);

        return Inertia::render('Account/Rma', [
            'rmas' => $rmas,
            'eligibleItems' => $eligibleItems,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'order_item_id' => ['required', 'integer', 'exists:order_items,id'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'issue_category' => ['required', 'string', 'max:80'],
            'description' => ['required', 'string', 'min:15', 'max:2000'],
            'resolution_type' => ['required', 'in:repair,replacement,refund'],
        ]);

        $orderItem = OrderItem::with('order')->findOrFail($validated['order_item_id']);
        abort_unless($orderItem->order->user_id === $request->user()->id, 403);

        if ($orderItem->order->status !== OrderStatus::Completed) {
            return back()->with('error', 'Klaim garansi hanya dapat diajukan untuk pesanan berstatus Selesai.');
        }

        $rma = RmaRequest::create([
            'rma_number' => 'RMA-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
            'order_id' => $orderItem->order_id,
            'order_item_id' => $orderItem->id,
            'user_id' => $request->user()->id,
            'serial_number' => $validated['serial_number'] ?: ($orderItem->serial_numbers[0] ?? null),
            'issue_category' => $validated['issue_category'],
            'description' => $validated['description'],
            'resolution_type' => $validated['resolution_type'],
            'status' => RmaStatus::Submitted,
        ]);

        return back()->with('success', "Tiket klaim garansi {$rma->rma_number} berhasil dibuat.");
    }
}
