<script setup lang="ts">
import { reactive, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import type { Paginated } from '@/types';
import { formatIDR } from '@/utils/format';

interface AdminOrderRow {
    id: number;
    order_number: string;
    customer_name: string;
    customer_email: string;
    status: string;
    status_label: string;
    payment_status_label: string;
    payment_method_label: string;
    shipping_courier: string;
    tracking_number: string | null;
    total_amount: number;
    items_count: number;
    created_at: string;
    items: Array<{
        id: number;
        product_name: string;
        variant_name: string;
        sku: string;
        quantity: number;
        serial_numbers: string[];
    }>;
}

const props = defineProps<{
    orders: Paginated<AdminOrderRow>;
    statusFilter: string;
    search: string;
    statusOptions: Array<{ value: string; label: string }>;
}>();

const searchInput = ref(props.search);
const orderForms = reactive<Record<number, { status: string; tracking_number: string }>>({});
const serialInputs = reactive<Record<number, string>>({});

for (const o of props.orders.data) {
    orderForms[o.id] = { status: o.status, tracking_number: o.tracking_number ?? '' };
    for (const item of o.items) {
        serialInputs[item.id] = item.serial_numbers.join(', ');
    }
}

function applyFilter(status: string): void {
    router.get(route('admin.orders.index'), { status: status || undefined, q: searchInput.value || undefined });
}

function saveOrder(orderId: number): void {
    const f = orderForms[orderId];
    if (!f) {
        return;
    }
    router.patch(route('admin.orders.status', { order: orderId }), f, { preserveScroll: true });
}

function saveSerial(itemId: number): void {
    router.patch(route('admin.order-items.serials', { orderItem: itemId }), {
        serial_numbers: serialInputs[itemId] ?? '',
    }, { preserveScroll: true });
}
</script>

<template>
    <AdminLayout>
        <Head title="Kelola Pesanan & Serial Number" />

        <div class="space-y-6">
            <div>
                <h1 class="text-2xl font-bold">Fulfillment Pesanan, Resi & Serial Number</h1>
                <p class="text-sm text-slate-500">Catat Nomor Seri (SN/IMEI) unit sebelum dikirim untuk validasi klaim garansi RMA.</p>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap gap-1.5">
                    <button
                        type="button"
                        :class="['rounded-xl px-3 py-1.5 text-xs font-semibold', statusFilter === '' ? 'bg-indigo-600 text-white' : 'bg-white dark:bg-slate-900']"
                        @click="applyFilter('')"
                    >
                        Semua
                    </button>
                    <button
                        v-for="opt in statusOptions"
                        :key="opt.value"
                        type="button"
                        :class="['rounded-xl px-3 py-1.5 text-xs font-semibold', statusFilter === opt.value ? 'bg-indigo-600 text-white' : 'bg-white dark:bg-slate-900']"
                        @click="applyFilter(opt.value)"
                    >
                        {{ opt.label }}
                    </button>
                </div>

                <form class="flex gap-2" @submit.prevent="applyFilter(statusFilter)">
                    <input v-model="searchInput" type="search" placeholder="Cari No. Invoice / Pelanggan..." class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-900" />
                    <button type="submit" class="rounded-xl bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white dark:bg-indigo-600">Cari</button>
                </form>
            </div>

            <div class="space-y-4">
                <div v-for="o in orders.data" :key="o.id" class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4 dark:border-slate-800">
                        <div>
                            <span class="font-mono text-xs font-bold text-indigo-600">{{ o.order_number }}</span>
                            <p class="text-sm font-bold">{{ o.customer_name }} ({{ o.customer_email }})</p>
                            <p class="text-xs text-slate-400">{{ o.created_at }} • {{ o.payment_method_label }} ({{ o.payment_status_label }}) • {{ o.shipping_courier }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-lg font-extrabold">{{ formatIDR(o.total_amount) }}</p>
                            <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-[11px] font-bold text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300">
                                {{ o.status_label }}
                            </span>
                        </div>
                    </div>

                    <!-- Serial Number Assignment per Item -->
                    <div class="mt-4 space-y-2">
                        <div v-for="item in o.items" :key="item.id" class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-slate-50 p-3 text-xs dark:bg-slate-950">
                            <div>
                                <p class="font-bold">{{ item.product_name }} ({{ item.variant_name }}) × {{ item.quantity }}</p>
                                <p class="font-mono text-[11px] text-slate-400">SKU: {{ item.sku }}</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <input
                                    v-model="serialInputs[item.id]"
                                    type="text"
                                    placeholder="SN / IMEI (pisahkan koma)"
                                    class="w-56 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 font-mono text-xs dark:border-slate-700 dark:bg-slate-900"
                                />
                                <button type="button" class="rounded-lg bg-slate-900 px-3 py-1.5 font-semibold text-white dark:bg-indigo-600" @click="saveSerial(item.id)">
                                    Catat SN
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Update Order Status & Resi -->
                    <div v-if="orderForms[o.id]" class="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4 text-xs dark:border-slate-800">
                        <select v-model="orderForms[o.id].status" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 dark:border-slate-700 dark:bg-slate-800">
                            <option v-for="opt in statusOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                        </select>
                        <input
                            v-model="orderForms[o.id].tracking_number"
                            type="text"
                            placeholder="Nomor Resi Kurir (cth: JNE-88392011)"
                            class="flex-1 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 font-mono dark:border-slate-700 dark:bg-slate-800"
                        />
                        <button type="button" class="rounded-xl bg-indigo-600 px-4 py-2 font-semibold text-white" @click="saveOrder(o.id)">
                            Perbarui Status & Resi
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
