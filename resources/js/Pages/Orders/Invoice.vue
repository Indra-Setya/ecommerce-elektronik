<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Printer } from '@lucide/vue';
import { formatIDR } from '@/utils/format';

defineProps<{
    order: {
        id: number;
        order_number: string;
        status_label: string;
        payment_status_label: string;
        payment_method_label: string;
        shipping_courier: string;
        shipping_service: string;
        tracking_number: string | null;
        subtotal: number;
        discount_amount: number;
        shipping_cost: number;
        insurance_fee: number;
        payment_fee: number;
        total_amount: number;
        shipping_address: Record<string, string>;
        customer_name: string;
        customer_email: string;
        created_at: string;
        paid_at: string | null;
        items: Array<{
            product_name: string;
            variant_name: string;
            sku: string;
            unit_price: number;
            quantity: number;
            subtotal: number;
            warranty_months: number;
            serial_numbers: string[];
        }>;
    };
}>();

function printPage(): void {
    window.print();
}
</script>

<template>
    <Head :title="`Invoice ${order.order_number}`" />

    <div class="min-h-dvh bg-slate-100 p-4 sm:p-10 dark:bg-slate-950">
        <div class="mx-auto max-w-3xl rounded-3xl bg-white p-8 text-slate-900 shadow-lg print:shadow-none">
            <div class="flex items-start justify-between border-b border-slate-200 pb-6">
                <div>
                    <h1 class="text-2xl font-extrabold text-indigo-600">VOLTARA ELECTRONICS</h1>
                    <p class="mt-1 text-xs text-slate-500">Faktur Resmi Penjualan & Sertifikat Garansi Elektronik</p>
                </div>
                <div class="text-right">
                    <p class="font-mono text-sm font-bold">{{ order.order_number }}</p>
                    <p class="text-xs text-slate-500">{{ order.created_at }}</p>
                    <button
                        type="button"
                        class="mt-2 inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white print:hidden"
                        @click="printPage"
                    >
                        <Printer class="size-3.5" />
                        Cetak / Simpan PDF
                    </button>
                </div>
            </div>

            <div class="mt-6 grid gap-6 text-xs sm:grid-cols-2">
                <div>
                    <p class="font-bold text-slate-400 uppercase">Ditagihkan Kepada</p>
                    <p class="mt-1 font-bold">{{ order.customer_name }}</p>
                    <p>{{ order.customer_email }}</p>
                    <p class="mt-2 font-semibold">{{ order.shipping_address.recipient_name }} ({{ order.shipping_address.phone }})</p>
                    <p>{{ order.shipping_address.street_address }}, {{ order.shipping_address.city }}, {{ order.shipping_address.province }}</p>
                </div>
                <div class="sm:text-right">
                    <p class="font-bold text-slate-400 uppercase">Informasi Pembayaran & Kurir</p>
                    <p class="mt-1">Status: <strong>{{ order.payment_status_label }}</strong></p>
                    <p>Metode: {{ order.payment_method_label }}</p>
                    <p>Kurir: {{ order.shipping_service }}</p>
                    <p v-if="order.tracking_number" class="font-mono">Resi: {{ order.tracking_number }}</p>
                </div>
            </div>

            <table class="mt-8 w-full border-collapse text-left text-xs">
                <thead>
                    <tr class="border-y border-slate-200 bg-slate-50 text-slate-500 uppercase">
                        <th class="py-2.5 px-3">Produk & Nomor Seri</th>
                        <th class="py-2.5 px-3 text-right">Harga</th>
                        <th class="py-2.5 px-3 text-center">Qty</th>
                        <th class="py-2.5 px-3 text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-for="item in order.items" :key="item.sku">
                        <td class="py-3 px-3">
                            <p class="font-bold">{{ item.product_name }}</p>
                            <p class="text-slate-500">{{ item.variant_name }} • SKU {{ item.sku }} • Garansi {{ item.warranty_months }} Bln</p>
                            <p v-if="item.serial_numbers.length > 0" class="mt-0.5 font-mono text-[11px] text-indigo-700">
                                SN: {{ item.serial_numbers.join(', ') }}
                            </p>
                        </td>
                        <td class="py-3 px-3 text-right">{{ formatIDR(item.unit_price) }}</td>
                        <td class="py-3 px-3 text-center">{{ item.quantity }}</td>
                        <td class="py-3 px-3 text-right font-bold">{{ formatIDR(item.subtotal) }}</td>
                    </tr>
                </tbody>
            </table>

            <div class="mt-6 flex justify-end">
                <dl class="w-64 space-y-1.5 text-xs">
                    <div class="flex justify-between"><span>Subtotal</span><span>{{ formatIDR(order.subtotal) }}</span></div>
                    <div class="flex justify-between"><span>Ongkos Kirim</span><span>{{ formatIDR(order.shipping_cost) }}</span></div>
                    <div v-if="order.insurance_fee > 0" class="flex justify-between"><span>Asuransi</span><span>{{ formatIDR(order.insurance_fee) }}</span></div>
                    <div v-if="order.discount_amount > 0" class="flex justify-between text-emerald-700"><span>Diskon</span><span>-{{ formatIDR(order.discount_amount) }}</span></div>
                    <div class="flex justify-between border-t border-slate-200 pt-2 text-base font-extrabold">
                        <span>Total</span><span>{{ formatIDR(order.total_amount) }}</span>
                    </div>
                </dl>
            </div>
        </div>
    </div>
</template>
