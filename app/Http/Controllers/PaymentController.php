<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\PaymentGatewaySimulatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentGatewaySimulatorService $paymentSimulator) {}

    public function show(Request $request, Order $order): Response
    {
        abort_unless($order->user_id === $request->user()->id || $request->user()->isStaffOrAdmin(), 403);

        $order->load(['items', 'latestPaymentTransaction.webhookLogs', 'statusHistories']);
        $trx = $order->latestPaymentTransaction;

        return Inertia::render('Payment/Show', [
            'order' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $order->status->value,
                'status_label' => $order->status->label(),
                'payment_status' => $order->payment_status->value,
                'payment_status_label' => $order->payment_status->label(),
                'payment_method' => $order->payment_method->value,
                'payment_method_label' => $order->payment_method->label(),
                'subtotal' => $order->subtotal,
                'discount_amount' => $order->discount_amount,
                'shipping_cost' => $order->shipping_cost,
                'insurance_fee' => $order->insurance_fee,
                'payment_fee' => $order->payment_fee,
                'total_amount' => $order->total_amount,
                'expires_at' => $order->expires_at?->toIso8601String(),
                'paid_at' => $order->paid_at?->translatedFormat('d M Y H:i'),
                'items' => $order->items->map(fn ($i): array => [
                    'id' => $i->id,
                    'product_name' => $i->product_name,
                    'variant_name' => $i->variant_name,
                    'quantity' => $i->quantity,
                    'subtotal' => $i->subtotal,
                ])->all(),
            ],
            'transaction' => $trx ? [
                'id' => $trx->id,
                'transaction_ref' => $trx->transaction_ref,
                'status' => $trx->status->value,
                'amount' => $trx->amount,
                'va_number' => $trx->va_number,
                'qris_payload' => $trx->qris_payload,
                'installment_plan' => $trx->installment_plan,
                'expires_at' => $trx->expires_at?->toIso8601String(),
                'webhook_logs' => $trx->webhookLogs->map(fn ($log): array => [
                    'id' => $log->id,
                    'event_type' => $log->event_type,
                    'signature' => $log->signature,
                    'payload' => $log->payload,
                    'created_at' => $log->created_at?->translatedFormat('d M Y H:i:s'),
                ])->all(),
            ] : null,
        ]);
    }

    public function simulate(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id || $request->user()->isStaffOrAdmin(), 403);

        $validated = $request->validate([
            'action' => ['required', 'in:success,failed,expired'],
            'channel' => ['nullable', 'string', 'max:50'],
        ]);

        $transaction = $order->latestPaymentTransaction;
        if (! $transaction || $transaction->status === PaymentStatus::Paid) {
            return back()->with('info', 'Transaksi ini sudah diselesaikan sebelumnya.');
        }

        if ($validated['action'] === 'success') {
            $this->paymentSimulator->simulateSuccess(
                $transaction,
                $validated['channel'] ?? 'interactive_simulator',
            );

            return redirect()->route('orders.show', ['order' => $order->id])
                ->with('success', "Pembayaran pesanan {$order->order_number} berhasil diverifikasi! Pesanan segera diproses.");
        }

        $this->paymentSimulator->simulateFailure($transaction, $validated['action']);

        return redirect()->route('orders.show', ['order' => $order->id])
            ->with('error', "Simulasi pembayaran {$validated['action']} diproses. Stok reservasi telah dikembalikan.");
    }
}
