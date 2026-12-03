<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { AlertTriangle, DollarSign, ShieldAlert, ShoppingBag, TrendingUp, Users, Webhook } from '@lucide/vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { formatIDR } from '@/utils/format';

const props = defineProps<{
    kpis: {
        gross_revenue: number;
        estimated_profit: number;
        paid_orders_count: number;
        average_order_value: number;
        pending_orders: number;
        open_rmas: number;
        customers_count: number;
    };
    revenueSeries: Array<{ date: string; revenue: number }>;
    lowStockVariants: Array<{
        id: number;
        sku: string;
        name: string;
        product_name: string;
        stock: number;
        reserved_stock: number;
        available_stock: number;
        threshold: number;
    }>;
    recentOrders: Array<{
        id: number;
        order_number: string;
        customer_name: string;
        status_label: string;
        payment_status_label: string;
        total_amount: number;
        created_at: string;
    }>;
    webhookLogs: Array<{
        id: number;
        order_number: string;
        event_type: string;
        signature: string;
        created_at: string;
    }>;
}>();

const maxRevenue = computed(() => Math.max(1, ...props.revenueSeries.map((d) => d.revenue)));
</script>

<template>
    <AdminLayout>
        <Head title="Admin Dashboard" />

        <div class="space-y-6">
            <div>
                <h1 class="text-2xl font-bold">Ringkasan Operasional Voltara</h1>
                <p class="text-sm text-slate-500">Analitik penjualan elektronik, estimasi profit HPP, stok menipis, & log gateway.</p>
            </div>

            <!-- KPIs -->
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                        <span>Pendapatan Lunas</span>
                        <DollarSign class="size-4 text-emerald-500" />
                    </div>
                    <p class="mt-2 text-2xl font-extrabold">{{ formatIDR(kpis.gross_revenue) }}</p>
                    <p class="mt-1 text-xs text-slate-400">{{ kpis.paid_orders_count }} transaksi terkonfirmasi</p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                        <span>Estimasi Margin Kotor</span>
                        <TrendingUp class="size-4 text-indigo-500" />
                    </div>
                    <p class="mt-2 text-2xl font-extrabold text-indigo-600 dark:text-indigo-400">{{ formatIDR(kpis.estimated_profit) }}</p>
                    <p class="mt-1 text-xs text-slate-400">Rata-rata order: {{ formatIDR(kpis.average_order_value) }}</p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                        <span>Pesanan Perlu Diproses</span>
                        <ShoppingBag class="size-4 text-amber-500" />
                    </div>
                    <p class="mt-2 text-2xl font-extrabold">{{ kpis.pending_orders }}</p>
                    <Link :href="route('admin.orders.index')" class="mt-1 inline-block text-xs font-semibold text-indigo-600 hover:underline">
                        Kelola Fulfillment →
                    </Link>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                        <span>Tiket RMA & Pelanggan</span>
                        <Users class="size-4 text-sky-500" />
                    </div>
                    <p class="mt-2 text-2xl font-extrabold">{{ kpis.open_rmas }} RMA</p>
                    <p class="mt-1 text-xs text-slate-400">{{ kpis.customers_count }} pelanggan terdaftar</p>
                </div>
            </div>

            <!-- 14-Day Revenue Chart + Low Stock -->
            <div class="grid gap-6 lg:grid-cols-12">
                <section class="rounded-2xl border border-slate-200 bg-white p-6 lg:col-span-8 dark:border-slate-800 dark:bg-slate-900">
                    <h2 class="text-base font-bold">Tren Penjualan 14 Hari Terakhir</h2>
                    <div class="mt-6 flex h-52 items-end gap-2">
                        <div v-for="bar in revenueSeries" :key="bar.date" class="group flex flex-1 flex-col items-center gap-2">
                            <div class="relative flex h-40 w-full items-end">
                                <div
                                    class="w-full rounded-t-lg bg-indigo-600/85 transition group-hover:bg-indigo-500"
                                    :style="{ height: `${Math.max(4, Math.round((bar.revenue / maxRevenue) * 100))}%` }"
                                    :title="`${bar.date}: ${formatIDR(bar.revenue)}`"
                                />
                            </div>
                            <span class="text-[10px] text-slate-400">{{ bar.date }}</span>
                        </div>
                    </div>
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-6 lg:col-span-4 dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center justify-between">
                        <h2 class="flex items-center gap-2 text-base font-bold">
                            <AlertTriangle class="size-4 text-amber-500" />
                            Peringatan Stok Menipis
                        </h2>
                        <Link :href="route('admin.products.index')" class="text-xs font-semibold text-indigo-600">Atur</Link>
                    </div>
                    <div v-if="lowStockVariants.length === 0" class="mt-4 text-xs text-slate-500">Semua stok varian dalam kondisi aman.</div>
                    <div v-else class="mt-4 space-y-3">
                        <div v-for="v in lowStockVariants" :key="v.id" class="flex items-center justify-between rounded-xl bg-amber-50/70 p-3 text-xs dark:bg-amber-950/20">
                            <div class="min-w-0 pr-2">
                                <p class="truncate font-bold">{{ v.product_name }}</p>
                                <p class="truncate text-slate-500">{{ v.sku }} • {{ v.name }}</p>
                            </div>
                            <span class="shrink-0 rounded-lg bg-amber-500 px-2 py-1 font-bold text-slate-950">Sisa {{ v.available_stock }}</span>
                        </div>
                    </div>
                </section>
            </div>

            <!-- Recent Orders & Webhook Logs -->
            <div class="grid gap-6 lg:grid-cols-12">
                <section class="rounded-2xl border border-slate-200 bg-white p-6 lg:col-span-7 dark:border-slate-800 dark:bg-slate-900">
                    <h2 class="text-base font-bold">Pesanan Terbaru</h2>
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="border-b border-slate-100 text-slate-400 dark:border-slate-800">
                                <tr>
                                    <th class="py-2">Invoice</th>
                                    <th class="py-2">Pelanggan</th>
                                    <th class="py-2">Status</th>
                                    <th class="py-2 text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <tr v-for="o in recentOrders" :key="o.id">
                                    <td class="py-2.5 font-mono font-bold text-indigo-600">{{ o.order_number }}</td>
                                    <td class="py-2.5">{{ o.customer_name }}</td>
                                    <td class="py-2.5">{{ o.status_label }}</td>
                                    <td class="py-2.5 text-right font-semibold">{{ formatIDR(o.total_amount) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-6 lg:col-span-5 dark:border-slate-800 dark:bg-slate-900">
                    <h2 class="flex items-center gap-2 text-base font-bold">
                        <Webhook class="size-4 text-indigo-600" />
                        Log Webhook Payment Gateway
                    </h2>
                    <div v-if="webhookLogs.length === 0" class="mt-4 text-xs text-slate-500">Belum ada callback webhook terekam.</div>
                    <div v-else class="mt-4 space-y-2.5">
                        <div v-for="log in webhookLogs" :key="log.id" class="rounded-xl border border-slate-100 p-3 text-xs dark:border-slate-800">
                            <div class="flex justify-between font-mono font-bold">
                                <span class="text-emerald-600">{{ log.event_type }}</span>
                                <span class="text-slate-400">{{ log.created_at }}</span>
                            </div>
                            <p class="mt-1 font-mono text-[11px]">{{ log.order_number }} • sig: {{ log.signature }}</p>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </AdminLayout>
</template>
