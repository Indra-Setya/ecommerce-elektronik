<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentWebhookLog;
use App\Models\ProductVariant;
use App\Models\RmaRequest;
use App\Models\User;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $paidOrders = Order::where('payment_status', PaymentStatus::Paid->value);

        $grossRevenue = (int) (clone $paidOrders)->sum('total_amount');
        $paidOrdersCount = (clone $paidOrders)->count();
        $averageOrderValue = $paidOrdersCount > 0 ? (int) round($grossRevenue / $paidOrdersCount) : 0;

        $totalCost = (int) OrderItem::whereHas('order', fn ($q) => $q->where('payment_status', PaymentStatus::Paid->value))
            ->selectRaw('COALESCE(SUM(cost_price * quantity), 0) as total_cogs')
            ->value('total_cogs');

        $productRevenue = (int) OrderItem::whereHas('order', fn ($q) => $q->where('payment_status', PaymentStatus::Paid->value))
            ->sum('subtotal');

        $estimatedProfit = max(0, $productRevenue - $totalCost);

        // 14-day revenue series computed in PHP from bounded query so it's 100% compatible across PostgreSQL & SQLite
        $since = now()->subDays(13)->startOfDay();
        $recentPaidOrders = Order::where('payment_status', PaymentStatus::Paid->value)
            ->where('created_at', '>=', $since)
            ->get(['created_at', 'total_amount']);

        $dailyBuckets = collect(range(13, 0))->map(function (int $daysAgo) use ($recentPaidOrders): array {
            $date = now()->subDays($daysAgo)->startOfDay();
            $dateKey = $date->format('Y-m-d');
            $dayTotal = $recentPaidOrders
                ->filter(fn (Order $o): bool => Carbon::parse($o->created_at)->format('Y-m-d') === $dateKey)
                ->sum('total_amount');

            return [
                'date' => $date->format('d M'),
                'revenue' => (int) $dayTotal,
            ];
        })->values()->all();

        $lowStockVariants = ProductVariant::with('product:id,name,slug')
            ->whereColumn('stock', '<=', 'low_stock_threshold')
            ->orderBy('stock')
            ->limit(8)
            ->get()
            ->map(fn (ProductVariant $v): array => [
                'id' => $v->id,
                'sku' => $v->sku,
                'name' => $v->name,
                'product_id' => $v->product_id,
                'product_name' => $v->product->name,
                'stock' => $v->stock,
                'reserved_stock' => $v->reserved_stock,
                'available_stock' => $v->availableStock(),
                'threshold' => $v->low_stock_threshold,
            ])->all();

        $recentOrders = Order::with('user:id,name,email')
            ->latest()
            ->limit(8)
            ->get()
            ->map(fn (Order $o): array => [
                'id' => $o->id,
                'order_number' => $o->order_number,
                'customer_name' => $o->user->name,
                'status' => $o->status->value,
                'status_label' => $o->status->label(),
                'payment_status' => $o->payment_status->value,
                'payment_status_label' => $o->payment_status->label(),
                'total_amount' => $o->total_amount,
                'created_at' => $o->created_at->translatedFormat('d M Y H:i'),
            ])->all();

        $webhookLogs = PaymentWebhookLog::latest('created_at')
            ->limit(6)
            ->get()
            ->map(fn (PaymentWebhookLog $log): array => [
                'id' => $log->id,
                'order_number' => $log->order_number,
                'event_type' => $log->event_type,
                'signature' => substr($log->signature, 0, 16).'...',
                'created_at' => $log->created_at?->translatedFormat('d M H:i:s'),
            ])->all();

        return Inertia::render('Admin/Dashboard', [
            'kpis' => [
                'gross_revenue' => $grossRevenue,
                'estimated_profit' => $estimatedProfit,
                'paid_orders_count' => $paidOrdersCount,
                'average_order_value' => $averageOrderValue,
                'pending_orders' => Order::whereIn('status', [OrderStatus::PendingPayment->value, OrderStatus::Paid->value, OrderStatus::Processing->value])->count(),
                'open_rmas' => RmaRequest::whereNotIn('status', ['completed', 'rejected'])->count(),
                'customers_count' => User::where('role', 'customer')->count(),
            ],
            'revenueSeries' => $dailyBuckets,
            'lowStockVariants' => $lowStockVariants,
            'recentOrders' => $recentOrders,
            'webhookLogs' => $webhookLogs,
        ]);
    }
}
