<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\PaymentTransaction;
use App\Models\PaymentWebhookLog;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

class PaymentGatewaySimulatorService
{
    public function simulateSuccess(PaymentTransaction $transaction, string $channel = 'manual_simulator'): Order
    {
        return DB::transaction(function () use ($transaction, $channel): Order {
            $lockedTrx = PaymentTransaction::whereKey($transaction->id)->lockForUpdate()->firstOrFail();
            $order = Order::with('items', 'user')->whereKey($lockedTrx->order_id)->lockForUpdate()->firstOrFail();

            if ($order->payment_status === PaymentStatus::Paid) {
                return $order;
            }

            $now = now();

            $payload = [
                'event' => 'payment.settlement',
                'transaction_ref' => $lockedTrx->transaction_ref,
                'order_number' => $order->order_number,
                'payment_method' => $lockedTrx->payment_method->value,
                'gross_amount' => $lockedTrx->amount,
                'status_code' => '200',
                'channel' => $channel,
                'settled_at' => $now->toIso8601String(),
            ];

            $signature = hash_hmac('sha256', json_encode($payload, JSON_THROW_ON_ERROR), config('app.key'));

            $lockedTrx->update([
                'status' => PaymentStatus::Paid,
                'paid_at' => $now,
                'gateway_response' => $payload,
            ]);

            $order->update([
                'status' => OrderStatus::Paid,
                'payment_status' => PaymentStatus::Paid,
                'paid_at' => $now,
            ]);

            foreach ($order->items as $item) {
                $variant = ProductVariant::with('product', 'activeFlashSaleItem')
                    ->whereKey($item->product_variant_id)
                    ->lockForUpdate()
                    ->first();

                if ($variant) {
                    $stockBefore = $variant->stock;
                    $stockAfter = max(0, $stockBefore - $item->quantity);

                    $variant->update([
                        'stock' => $stockAfter,
                        'reserved_stock' => max(0, $variant->reserved_stock - $item->quantity),
                    ]);

                    $variant->product->increment('sold_count', $item->quantity);

                    if ($variant->activeFlashSaleItem) {
                        $variant->activeFlashSaleItem->increment('sold_count', $item->quantity);
                    }

                    StockMovement::create([
                        'product_variant_id' => $variant->id,
                        'user_id' => $order->user_id,
                        'type' => 'out',
                        'quantity' => -$item->quantity,
                        'stock_before' => $stockBefore,
                        'stock_after' => $stockAfter,
                        'reference_type' => Order::class,
                        'reference_id' => $order->id,
                        'notes' => "Pembayaran terkonfirmasi untuk {$order->order_number}",
                    ]);
                }

                $item->update([
                    'warranty_expires_at' => $now->copy()->addMonths($item->warranty_months),
                ]);
            }

            if ($order->user) {
                $earnedPoints = (int) floor($order->subtotal / 10000);
                if ($earnedPoints > 0) {
                    $order->user->increment('loyalty_points', $earnedPoints);
                }
            }

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'user_id' => $order->user_id,
                'status' => OrderStatus::Paid,
                'title' => 'Pembayaran Terverifikasi',
                'description' => "Pembayaran {$lockedTrx->payment_method->label()} berhasil dikonfirmasi via simulator gateway ({$lockedTrx->transaction_ref}).",
                'created_at' => $now,
            ]);

            PaymentWebhookLog::create([
                'payment_transaction_id' => $lockedTrx->id,
                'order_number' => $order->order_number,
                'event_type' => 'payment.settlement',
                'payload' => $payload,
                'signature' => $signature,
                'processed_at' => $now,
                'created_at' => $now,
            ]);

            return $order->fresh(['items', 'latestPaymentTransaction', 'statusHistories']);
        });
    }

    public function simulateFailure(PaymentTransaction $transaction, string $failureState = 'expired'): Order
    {
        return DB::transaction(function () use ($transaction, $failureState): Order {
            $lockedTrx = PaymentTransaction::whereKey($transaction->id)->lockForUpdate()->firstOrFail();
            $order = Order::with('items')->whereKey($lockedTrx->order_id)->lockForUpdate()->firstOrFail();

            if ($order->payment_status === PaymentStatus::Paid) {
                return $order;
            }

            $now = now();
            $targetPaymentStatus = $failureState === 'failed' ? PaymentStatus::Failed : PaymentStatus::Expired;

            $payload = [
                'event' => "payment.{$targetPaymentStatus->value}",
                'transaction_ref' => $lockedTrx->transaction_ref,
                'order_number' => $order->order_number,
                'status_code' => $failureState === 'failed' ? '402' : '408',
                'timestamp' => $now->toIso8601String(),
            ];

            $signature = hash_hmac('sha256', json_encode($payload, JSON_THROW_ON_ERROR), config('app.key'));

            $lockedTrx->update([
                'status' => $targetPaymentStatus,
                'gateway_response' => $payload,
            ]);

            $order->update([
                'status' => OrderStatus::Cancelled,
                'payment_status' => $targetPaymentStatus,
                'cancelled_at' => $now,
            ]);

            foreach ($order->items as $item) {
                $variant = ProductVariant::whereKey($item->product_variant_id)->lockForUpdate()->first();
                if ($variant) {
                    $variant->update([
                        'reserved_stock' => max(0, $variant->reserved_stock - $item->quantity),
                    ]);

                    StockMovement::create([
                        'product_variant_id' => $variant->id,
                        'user_id' => $order->user_id,
                        'type' => 'release',
                        'quantity' => $item->quantity,
                        'stock_before' => $variant->stock,
                        'stock_after' => $variant->stock,
                        'reference_type' => Order::class,
                        'reference_id' => $order->id,
                        'notes' => "Pelepasan reservasi stok karena pembayaran {$targetPaymentStatus->label()} ({$order->order_number})",
                    ]);
                }
            }

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'user_id' => $order->user_id,
                'status' => OrderStatus::Cancelled,
                'title' => 'Pesanan Dibatalkan Otomatis',
                'description' => "Pembayaran berstatus {$targetPaymentStatus->label()}. Reservasi stok telah dikembalikan.",
                'created_at' => $now,
            ]);

            PaymentWebhookLog::create([
                'payment_transaction_id' => $lockedTrx->id,
                'order_number' => $order->order_number,
                'event_type' => "payment.{$targetPaymentStatus->value}",
                'payload' => $payload,
                'signature' => $signature,
                'processed_at' => $now,
                'created_at' => $now,
            ]);

            return $order->fresh(['items', 'latestPaymentTransaction', 'statusHistories']);
        });
    }
}
