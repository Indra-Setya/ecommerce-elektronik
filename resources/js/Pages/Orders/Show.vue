<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { CheckCircle2, FileText, ShieldCheck, Truck } from '@lucide/vue';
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
        payment_method_label: string;
        installment_months: number | null;
        shipping_courier: string;
        shipping_service: string;
        shipping_etd: string | null;
        shipping_insurance: boolean;
        insurance_fee: number;
        tracking_number: string | null;
        subtotal: number;
        discount_amount: number;
        voucher_code: string | null;
        shipping_cost: number;
        payment_fee: number;
        total_amount: number;
        shipping_address: Record<string, string>;
        customer_notes: string | null;
        created_at: string;
        items: Array<{
            id: number;
            product_slug: string | null;
            product_name: string;
            variant_name: string;
            sku: string;
            unit_price: number;
            quantity: number;
            subtotal: number;
            warranty_months: number;
            warranty_expires_at: string | null;
            serial_numbers: string[];
            image_url: string;
        }>;
        histories: Array<{
            id: number;
            status: string;
            title: string;
            description: string | null;
            created_at: string;
        }>;
    };
}>();

function confirmReceived(): void {
    router.post(route('orders.confirm', { order: props.order.id }));
}
</script>

<template>
    <StorefrontLayout>
        <Head :title="`Detail Pesanan ${order.order_number}`" />

        <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <span class="font-mono text-xs font-bold text-indigo-600">{{ order.order_number }}</span>
                    <h1 class="mt-0.5 text-2xl font-bold">{{ order.status_label }}</h1>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Link
                        v-if="order.payment_status === 'pending'"
                        :href="route('payment.show', { order: order.id })"
                        class="rounded-xl bg-amber-500 px-4 py-2 text-xs font-bold text-slate-950"
                    >
                        Selesaikan Pembayaran
                    </Link>
                    <button
                        v-if="order.status === 'shipped' || order.status === 'delivered'"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white"
                        @click="confirmReceived"
                    >
                        <CheckCircle2 class="size-4" />
                        Konfirmasi Pesanan Diterima
                    </button>
                    <Link
                        :href="route('orders.invoice', { order: order.id })"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold dark:border-slate-700 dark:bg-slate-900"
                    >
                        <FileText class="size-4" />
                        Cetak Invoice
                    </Link>
                </div>
            </div>

            <div class="mt-6 grid gap-6 lg:grid-cols-12">
                <div class="space-y-6 lg:col-span-8">
                    <!-- Items & Serial Numbers -->
                    <section class="rounded-3xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                        <h2 class="text-base font-bold">Daftar Produk & Nomor Seri Garansi</h2>
                        <div class="mt-4 divide-y divide-slate-100 dark:divide-slate-800">
                            <div v-for="item in order.items" :key="item.id" class="flex flex-col gap-4 py-4 sm:flex-row sm:justify-between">
                                <div class="flex gap-3">
                                    <img :src="item.image_url" :alt="item.product_name" class="size-16 rounded-xl object-cover" />
                                    <div>
                                        <Link
                                            v-if="item.product_slug"
                                            :href="route('catalog.show', { product: item.product_slug })"
                                            class="text-sm font-bold hover:text-indigo-600"
                                        >
                                            {{ item.product_name }}
                                        </Link>
                                        <p class="text-xs text-slate-500">{{ item.variant_name }} • SKU {{ item.sku }}</p>
                                        <p class="mt-1 flex items-center gap-1 text-[11px] text-emerald-600 dark:text-emerald-400">
                                            <ShieldCheck class="size-3.5" />
                                            Garansi {{ item.warranty_months }} Bln
                                            <span v-if="item.warranty_expires_at">(s/d {{ item.warranty_expires_at }})</span>
                                        </p>
                                        <div v-if="item.serial_numbers.length > 0" class="mt-1.5 flex flex-wrap gap-1">
                                            <span
                                                v-for="sn in item.serial_numbers"
                                                :key="sn"
                                                class="rounded bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-semibold dark:bg-slate-800"
                                            >
                                                SN: {{ sn }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div class="text-right text-sm">
                                    <p class="font-bold">{{ formatIDR(item.subtotal) }}</p>
                                    <p class="text-xs text-slate-400">{{ item.quantity }} × {{ formatIDR(item.unit_price) }}</p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Tracking Timeline -->
                    <section class="rounded-3xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                        <h2 class="flex items-center gap-2 text-base font-bold">
                            <Truck class="size-5 text-indigo-600" />
                            Linimasa Status Pesanan
                        </h2>
                        <ol class="mt-4 space-y-4 border-l-2 border-indigo-200 pl-4 dark:border-indigo-900">
                            <li v-for="h in order.histories" :key="h.id" class="relative">
                                <span class="absolute -left-[23px] top-1 size-3 rounded-full bg-indigo-600 ring-4 ring-white dark:ring-slate-900" />
                                <p class="text-sm font-bold">{{ h.title }}</p>
                                <p class="text-xs text-slate-500">{{ h.description }}</p>
                                <span class="text-[11px] text-slate-400">{{ h.created_at }}</span>
                            </li>
                        </ol>
                    </section>
                </div>

                <!-- Summary -->
                <aside class="space-y-6 lg:col-span-4">
                    <div class="rounded-3xl border border-slate-200 bg-white p-6 text-xs dark:border-slate-800 dark:bg-slate-900">
                        <h2 class="text-sm font-bold">Pengiriman & Alamat</h2>
                        <p class="mt-2 font-semibold">{{ order.shipping_service }}</p>
                        <p v-if="order.tracking_number" class="mt-1 font-mono text-indigo-600">Resi: {{ order.tracking_number }}</p>
                        <div class="mt-3 border-t border-slate-100 pt-3 text-slate-600 dark:border-slate-800 dark:text-slate-300">
                            <p class="font-bold">{{ order.shipping_address.recipient_name }} ({{ order.shipping_address.phone }})</p>
                            <p class="mt-1">
                                {{ order.shipping_address.street_address }}, {{ order.shipping_address.district }}, {{ order.shipping_address.city }}, {{ order.shipping_address.province }} {{ order.shipping_address.postal_code }}
                            </p>
                        </div>
                    </div>

                    <div class="rounded-3xl border border-slate-200 bg-white p-6 text-xs dark:border-slate-800 dark:bg-slate-900">
                        <h2 class="text-sm font-bold">Rincian Pembayaran</h2>
                        <p class="mt-1 text-slate-500">{{ order.payment_method_label }} • {{ order.payment_status_label }}</p>
                        <dl class="mt-4 space-y-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                            <div class="flex justify-between"><dt>Subtotal</dt><dd>{{ formatIDR(order.subtotal) }}</dd></div>
                            <div class="flex justify-between"><dt>Ongkir</dt><dd>{{ formatIDR(order.shipping_cost) }}</dd></div>
                            <div v-if="order.insurance_fee > 0" class="flex justify-between"><dt>Asuransi</dt><dd>{{ formatIDR(order.insurance_fee) }}</dd></div>
                            <div v-if="order.payment_fee > 0" class="flex justify-between"><dt>Biaya Layanan</dt><dd>{{ formatIDR(order.payment_fee) }}</dd></div>
                            <div v-if="order.discount_amount > 0" class="flex justify-between text-emerald-600"><dt>Diskon</dt><dd>-{{ formatIDR(order.discount_amount) }}</dd></div>
                            <div class="flex justify-between border-t border-slate-100 pt-2 text-base font-extrabold dark:border-slate-800">
                                <dt>Total</dt><dd class="text-indigo-600 dark:text-indigo-400">{{ formatIDR(order.total_amount) }}</dd>
                            </div>
                        </dl>
                    </div>
                </aside>
            </div>
        </div>
    </StorefrontLayout>
</template>
