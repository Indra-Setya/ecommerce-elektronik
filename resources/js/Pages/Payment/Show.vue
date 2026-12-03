<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Check, CheckCircle2, Clock, Copy, QrCode, ShieldCheck, Terminal, XCircle } from '@lucide/vue';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import { formatIDR } from '@/utils/format';

const props = defineProps<{
    order: {
        id: number;
        order_number: string;
        status: string;
        status_label: string;
        payment_status: string;
        payment_status_label: string;
        payment_method: string;
        payment_method_label: string;
        subtotal: number;
        discount_amount: number;
        shipping_cost: number;
        insurance_fee: number;
        payment_fee: number;
        total_amount: number;
        expires_at: string | null;
        paid_at: string | null;
        items: Array<{ id: number; product_name: string; variant_name: string; quantity: number; subtotal: number }>;
    };
    transaction: {
        id: number;
        transaction_ref: string;
        status: string;
        amount: number;
        va_number: string | null;
        qris_payload: string | null;
        installment_plan: { months: number; monthly_amount: number; interest_rate: number } | null;
        webhook_logs: Array<{ id: number; event_type: string; signature: string; payload: Record<string, unknown>; created_at: string }>;
    } | null;
}>();

const copied = ref(false);
const processing = ref(false);

async function copyText(val: string): Promise<void> {
    try {
        await navigator.clipboard.writeText(val);
        copied.value = true;
        window.setTimeout(() => (copied.value = false), 2000);
    } catch {
        // Ignore
    }
}

function simulate(action: 'success' | 'failed' | 'expired'): void {
    processing.value = true;
    router.post(
        route('payment.simulate', { order: props.order.id }),
        { action, channel: 'voltara_payment_simulator' },
        { onFinish: () => (processing.value = false) },
    );
}
</script>

<template>
    <StorefrontLayout>
        <Head :title="`Pembayaran ${order.order_number}`" />

        <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6">
            <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8 dark:border-slate-800 dark:bg-slate-900">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-5 dark:border-slate-800">
                    <div>
                        <span class="font-mono text-xs font-semibold text-indigo-600">{{ order.order_number }}</span>
                        <h1 class="mt-1 text-2xl font-bold">Gateway Simulasi Pembayaran</h1>
                    </div>
                    <span
                        :class="[
                            'inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-bold',
                            order.payment_status === 'paid'
                                ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300'
                                : order.payment_status === 'pending'
                                  ? 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300'
                                  : 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300',
                        ]"
                    >
                        <Clock v-if="order.payment_status === 'pending'" class="size-3.5" />
                        <CheckCircle2 v-else-if="order.payment_status === 'paid'" class="size-3.5" />
                        <XCircle v-else class="size-3.5" />
                        {{ order.payment_status_label }}
                    </span>
                </div>

                <div class="mt-6 grid gap-6 md:grid-cols-12">
                    <!-- Payment Instructions -->
                    <div class="space-y-4 md:col-span-7">
                        <div class="rounded-2xl bg-slate-50 p-5 dark:bg-slate-950">
                            <p class="text-xs font-semibold text-slate-500">Total Tagihan Pembayaran</p>
                            <p class="mt-1 text-3xl font-extrabold text-indigo-600 dark:text-indigo-400">{{ formatIDR(order.total_amount) }}</p>
                            <p class="mt-2 text-xs text-slate-500">
                                Metode: <strong>{{ order.payment_method_label }}</strong> • Ref: <code class="font-mono">{{ transaction?.transaction_ref }}</code>
                            </p>
                        </div>

                        <div v-if="transaction?.va_number" class="rounded-2xl border border-indigo-200 bg-indigo-50/50 p-5 dark:border-indigo-900 dark:bg-indigo-950/30">
                            <p class="text-xs font-bold text-indigo-900 dark:text-indigo-200">Nomor Virtual Account</p>
                            <div class="mt-2 flex items-center justify-between gap-2">
                                <span class="font-mono text-xl font-extrabold tracking-wider">{{ transaction.va_number }}</span>
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1 rounded-xl bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white"
                                    @click="copyText(transaction.va_number!)"
                                >
                                    <Check v-if="copied" class="size-3.5" />
                                    <Copy v-else class="size-3.5" />
                                    {{ copied ? 'Disalin' : 'Salin VA' }}
                                </button>
                            </div>
                        </div>

                        <div v-else-if="transaction?.qris_payload" class="rounded-2xl border border-slate-200 p-5 text-center dark:border-slate-700">
                            <QrCode class="mx-auto size-28 text-slate-800 dark:text-slate-100" />
                            <p class="mt-2 text-xs font-semibold">Scan QRIS Simulasi di atas menggunakan aplikasi E-Wallet / M-Banking</p>
                            <p class="mt-1 truncate font-mono text-[10px] text-slate-400">{{ transaction.qris_payload }}</p>
                        </div>

                        <div v-else-if="transaction?.installment_plan" class="rounded-2xl border border-indigo-200 bg-indigo-50/50 p-5 text-xs dark:border-indigo-900 dark:bg-indigo-950/30">
                            <p class="font-bold">Rencana Cicilan 0% ({{ transaction.installment_plan.months }} Bulan)</p>
                            <p class="mt-1 text-lg font-extrabold text-indigo-700 dark:text-indigo-300">
                                {{ formatIDR(transaction.installment_plan.monthly_amount) }} / bulan
                            </p>
                        </div>

                        <!-- Interactive Gateway Controls -->
                        <div v-if="order.payment_status === 'pending'" class="rounded-2xl border border-slate-200 bg-slate-900 p-5 text-white dark:border-slate-700">
                            <p class="flex items-center gap-2 text-xs font-bold text-indigo-300 uppercase">
                                <Terminal class="size-4" />
                                Simulator Webhook Payment Gateway
                            </p>
                            <p class="mt-1 text-xs text-slate-300">
                                Klik salah satu tombol di bawah untuk memicu callback pembayaran & memperbarui stok secara atomik.
                            </p>
                            <div class="mt-4 flex flex-wrap gap-2.5">
                                <button
                                    type="button"
                                    :disabled="processing"
                                    class="flex-1 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-emerald-500 disabled:opacity-50"
                                    @click="simulate('success')"
                                >
                                    Simulasikan Bayar Berhasil
                                </button>
                                <button
                                    type="button"
                                    :disabled="processing"
                                    class="rounded-xl border border-rose-500/60 px-4 py-2.5 text-xs font-semibold text-rose-300 transition hover:bg-rose-950"
                                    @click="simulate('failed')"
                                >
                                    Simulasikan Gagal / Batal
                                </button>
                            </div>
                        </div>

                        <div v-else class="flex gap-3">
                            <Link :href="route('orders.show', { order: order.id })" class="rounded-xl bg-indigo-600 px-5 py-2.5 text-xs font-semibold text-white">
                                Lihat Detail Pesanan
                            </Link>
                            <Link :href="route('orders.invoice', { order: order.id })" class="rounded-xl border border-slate-200 px-5 py-2.5 text-xs font-semibold dark:border-slate-700">
                                Cetak Invoice
                            </Link>
                        </div>
                    </div>

                    <!-- Summary & Webhook Logs -->
                    <div class="space-y-4 md:col-span-5">
                        <div class="rounded-2xl border border-slate-200 p-4 text-xs dark:border-slate-800">
                            <h2 class="font-bold">Rincian Item</h2>
                            <div class="mt-3 space-y-2">
                                <div v-for="item in order.items" :key="item.id" class="flex justify-between gap-2">
                                    <span>{{ item.product_name }} ({{ item.quantity }}x)</span>
                                    <span class="font-semibold">{{ formatIDR(item.subtotal) }}</span>
                                </div>
                            </div>
                            <div class="mt-3 border-t border-slate-100 pt-2 text-slate-500 dark:border-slate-800">
                                <p class="flex justify-between"><span>Ongkir + Asuransi</span><span>{{ formatIDR(order.shipping_cost + order.insurance_fee) }}</span></p>
                                <p v-if="order.discount_amount > 0" class="flex justify-between text-emerald-600"><span>Diskon</span><span>-{{ formatIDR(order.discount_amount) }}</span></p>
                            </div>
                        </div>

                        <div class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4 text-xs text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/30 dark:text-emerald-200">
                            <span class="flex items-center gap-1.5 font-bold">
                                <ShieldCheck class="size-4" />
                                Transaksi Terenkripsi HMAC-SHA256
                            </span>
                            <p class="mt-1">Setiap simulasi callback menghasilkan log webhook dengan tanda tangan kriptografis.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </StorefrontLayout>
</template>
