<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Package } from '@lucide/vue';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import type { Paginated } from '@/types';
import { formatIDR } from '@/utils/format';

interface OrderSummary {
    id: number;
    order_number: string;
    status: string;
    status_label: string;
    payment_status: string;
    payment_status_label: string;
    payment_method_label: string;
    shipping_courier: string;
    tracking_number: string | null;
    total_amount: number;
    created_at: string;
    items: Array<{
        id: number;
        product_name: string;
        variant_name: string;
        quantity: number;
        subtotal: number;
        image_url: string;
    }>;
}

defineProps<{
    orders: Paginated<OrderSummary>;
    statusFilter: string;
    statusOptions: Array<{ value: string; label: string }>;
}>();

function filterByStatus(status: string): void {
    router.get(route('orders.index'), { status: status || undefined });
}
</script>

<template>
    <StorefrontLayout>
        <Head title="Riwayat Pesanan" />

        <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
            <h1 class="text-2xl font-bold">Riwayat Pesanan Saya</h1>

            <div class="mt-4 flex flex-wrap gap-2">
                <button
                    type="button"
                    :class="[
                        'rounded-xl px-3.5 py-1.5 text-xs font-semibold',
                        statusFilter === '' ? 'bg-indigo-600 text-white' : 'bg-white text-slate-600 dark:bg-slate-900 dark:text-slate-300',
                    ]"
                    @click="filterByStatus('')"
                >
                    Semua
                </button>
                <button
                    v-for="opt in statusOptions"
                    :key="opt.value"
                    type="button"
                    :class="[
                        'rounded-xl px-3.5 py-1.5 text-xs font-semibold',
                        statusFilter === opt.value ? 'bg-indigo-600 text-white' : 'bg-white text-slate-600 dark:bg-slate-900 dark:text-slate-300',
                    ]"
                    @click="filterByStatus(opt.value)"
                >
                    {{ opt.label }}
                </button>
            </div>

            <div
                v-if="orders.data.length === 0"
                class="mt-6 rounded-3xl border border-dashed border-slate-300 bg-white p-14 text-center dark:border-slate-700 dark:bg-slate-900"
            >
                <Package class="mx-auto size-12 text-slate-300" />
                <p class="mt-4 text-base font-bold">Belum ada pesanan pada filter ini</p>
                <Link :href="route('catalog.index')" class="mt-4 inline-flex rounded-xl bg-indigo-600 px-5 py-2.5 text-xs font-semibold text-white">
                    Mulai Belanja
                </Link>
            </div>

            <div v-else class="mt-6 space-y-4">
                <div
                    v-for="order in orders.data"
                    :key="order.id"
                    class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
                >
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3 dark:border-slate-800">
                        <div class="flex flex-wrap items-center gap-3 text-xs">
                            <span class="font-mono font-bold text-indigo-600">{{ order.order_number }}</span>
                            <span class="text-slate-400">{{ order.created_at }}</span>
                            <span v-if="order.tracking_number" class="rounded bg-slate-100 px-2 py-0.5 font-mono dark:bg-slate-800">
                                Resi: {{ order.tracking_number }}
                            </span>
                        </div>
                        <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-bold text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300">
                            {{ order.status_label }}
                        </span>
                    </div>

                    <div class="mt-4 space-y-2.5">
                        <div v-for="item in order.items" :key="item.id" class="flex items-center justify-between gap-3 text-xs">
                            <div class="flex items-center gap-3">
                                <img :src="item.image_url" :alt="item.product_name" class="size-12 rounded-lg object-cover" />
                                <div>
                                    <p class="font-bold">{{ item.product_name }}</p>
                                    <p class="text-slate-500">{{ item.variant_name }} × {{ item.quantity }}</p>
                                </div>
                            </div>
                            <span class="font-semibold">{{ formatIDR(item.subtotal) }}</span>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3 dark:border-slate-800">
                        <div class="text-xs">
                            <span class="text-slate-500">Total Tagihan:</span>
                            <strong class="ml-1.5 text-base text-slate-900 dark:text-white">{{ formatIDR(order.total_amount) }}</strong>
                        </div>
                        <div class="flex gap-2">
                            <Link
                                v-if="order.payment_status === 'pending'"
                                :href="route('payment.show', { order: order.id })"
                                class="rounded-xl bg-amber-500 px-4 py-2 text-xs font-bold text-slate-950"
                            >
                                Bayar Sekarang
                            </Link>
                            <Link
                                :href="route('orders.show', { order: order.id })"
                                class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white"
                            >
                                Detail & Lacak
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </StorefrontLayout>
</template>
