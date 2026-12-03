<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowRight, Minus, Plus, ShieldCheck, ShoppingBag, Tag, Trash2, X } from '@lucide/vue';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import type { CartPayload } from '@/types';
import { formatIDR, formatWeight } from '@/utils/format';

defineProps<{
    cart: CartPayload;
}>();

const voucherForm = useForm({
    voucher_code: '',
});

function updateQty(itemId: number, quantity: number): void {
    router.patch(route('cart.items.update', { cartItem: itemId }), { quantity }, { preserveScroll: true });
}

function toggleSelect(itemId: number, isSelected: boolean): void {
    router.patch(route('cart.items.update', { cartItem: itemId }), { is_selected: isSelected }, { preserveScroll: true });
}

function removeItem(itemId: number): void {
    router.delete(route('cart.items.destroy', { cartItem: itemId }), { preserveScroll: true });
}

function applyVoucher(): void {
    voucherForm.post(route('cart.voucher.apply'), {
        preserveScroll: true,
        onSuccess: () => voucherForm.reset(),
    });
}

function removeVoucher(): void {
    router.delete(route('cart.voucher.remove'), { preserveScroll: true });
}
</script>

<template>
    <StorefrontLayout>
        <Head title="Keranjang Belanja" />

        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
            <h1 class="text-2xl font-bold">Keranjang Belanja ({{ cart.total_count }} Item)</h1>

            <div
                v-if="cart.items.length === 0"
                class="mt-6 rounded-3xl border border-dashed border-slate-300 bg-white p-14 text-center dark:border-slate-700 dark:bg-slate-900"
            >
                <ShoppingBag class="mx-auto size-12 text-slate-300 dark:text-slate-700" />
                <h2 class="mt-4 text-lg font-bold">Keranjang belanja Anda masih kosong</h2>
                <p class="mt-1 text-sm text-slate-500">Mulai jelajahi laptop, smartphone, monitor, dan aksesoris resmi di Voltara.</p>
                <Link :href="route('catalog.index')" class="mt-5 inline-flex rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white">
                    Belanja Sekarang
                </Link>
            </div>

            <div v-else class="mt-6 grid gap-8 lg:grid-cols-12">
                <!-- Items -->
                <div class="space-y-4 lg:col-span-8">
                    <div
                        v-for="item in cart.items"
                        :key="item.id"
                        class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center dark:border-slate-800 dark:bg-slate-900"
                    >
                        <div class="flex items-center gap-3">
                            <input
                                type="checkbox"
                                :checked="item.is_selected"
                                aria-label="Pilih item untuk checkout"
                                class="size-4 rounded border-slate-300 text-indigo-600"
                                @change="toggleSelect(item.id, !item.is_selected)"
                            />
                            <Link :href="route('catalog.show', { product: item.product_slug })" class="size-20 shrink-0 overflow-hidden rounded-xl bg-slate-100 dark:bg-slate-950">
                                <img :src="item.image_url" :alt="item.product_name" class="h-full w-full object-cover" />
                            </Link>
                        </div>

                        <div class="min-w-0 flex-1">
                            <span class="text-[11px] font-bold text-indigo-600 uppercase dark:text-indigo-400">{{ item.brand_name }}</span>
                            <Link :href="route('catalog.show', { product: item.product_slug })" class="block truncate text-sm font-bold hover:text-indigo-600">
                                {{ item.product_name }}
                            </Link>
                            <p class="text-xs text-slate-500">{{ item.variant_name }} • SKU {{ item.sku }}</p>
                            <div class="mt-1 flex items-center gap-3 text-[11px] text-emerald-600 dark:text-emerald-400">
                                <span class="inline-flex items-center gap-1">
                                    <ShieldCheck class="size-3.5" />
                                    Garansi {{ item.warranty_months }} Bln
                                </span>
                                <span class="text-slate-400">Stok tersedia: {{ item.available_stock }}</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-4 sm:flex-col sm:items-end">
                            <div class="text-right">
                                <p class="text-base font-extrabold text-slate-900 dark:text-white">{{ formatIDR(item.line_total) }}</p>
                                <p class="text-[11px] text-slate-400">{{ formatIDR(item.unit_price) }} / unit</p>
                            </div>

                            <div class="flex items-center gap-2">
                                <div class="flex items-center rounded-xl border border-slate-200 dark:border-slate-700">
                                    <button type="button" class="p-1.5 hover:bg-slate-100 dark:hover:bg-slate-800" @click="updateQty(item.id, item.quantity - 1)">
                                        <Minus class="size-3.5" />
                                    </button>
                                    <span class="w-8 text-center text-xs font-bold">{{ item.quantity }}</span>
                                    <button
                                        type="button"
                                        :disabled="item.quantity >= item.available_stock"
                                        class="p-1.5 hover:bg-slate-100 disabled:opacity-40 dark:hover:bg-slate-800"
                                        @click="updateQty(item.id, item.quantity + 1)"
                                    >
                                        <Plus class="size-3.5" />
                                    </button>
                                </div>
                                <button type="button" class="rounded-lg p-2 text-slate-400 hover:bg-rose-50 hover:text-rose-600" @click="removeItem(item.id)">
                                    <Trash2 class="size-4" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Summary -->
                <aside class="lg:col-span-4">
                    <div class="sticky top-24 space-y-5 rounded-3xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                        <h2 class="text-lg font-bold">Ringkasan Belanja</h2>

                        <!-- Voucher -->
                        <div>
                            <label class="mb-1.5 flex items-center gap-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300">
                                <Tag class="size-3.5 text-indigo-600" />
                                Kode Voucher Promo
                            </label>
                            <div v-if="cart.voucher" class="flex items-center justify-between rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs dark:border-emerald-900 dark:bg-emerald-950/40">
                                <div>
                                    <span class="font-mono font-bold text-emerald-700 dark:text-emerald-300">{{ cart.voucher.code }}</span>
                                    <p class="text-[11px] text-emerald-600">{{ cart.voucher.name }}</p>
                                </div>
                                <button type="button" class="rounded p-1 text-emerald-700 hover:bg-emerald-100" @click="removeVoucher">
                                    <X class="size-4" />
                                </button>
                            </div>
                            <form v-else class="flex gap-2" @submit.prevent="applyVoucher">
                                <input
                                    v-model="voucherForm.voucher_code"
                                    type="text"
                                    placeholder="Cth: VOLTARA10"
                                    class="flex-1 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 font-mono text-xs uppercase dark:border-slate-700 dark:bg-slate-800"
                                />
                                <button type="submit" :disabled="voucherForm.processing" class="rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white dark:bg-indigo-600">
                                    Pakai
                                </button>
                            </form>
                            <p v-if="voucherForm.errors.voucher_code" class="mt-1 text-xs text-rose-500">{{ voucherForm.errors.voucher_code }}</p>
                        </div>

                        <dl class="space-y-2.5 border-t border-slate-100 pt-4 text-sm dark:border-slate-800">
                            <div class="flex justify-between">
                                <dt class="text-slate-500">Produk Terpilih ({{ cart.selected_count }} unit)</dt>
                                <dd class="font-semibold">{{ formatIDR(cart.selected_subtotal) }}</dd>
                            </div>
                            <div class="flex justify-between text-xs text-slate-400">
                                <dt>Estimasi Berat</dt>
                                <dd>{{ formatWeight(cart.selected_weight_grams) }}</dd>
                            </div>
                            <div v-if="cart.discount_amount > 0" class="flex justify-between text-emerald-600 dark:text-emerald-400">
                                <dt>Potongan Voucher</dt>
                                <dd class="font-semibold">-{{ formatIDR(cart.discount_amount) }}</dd>
                            </div>
                            <div class="flex justify-between border-t border-slate-100 pt-3 text-base font-bold dark:border-slate-800">
                                <dt>Subtotal Sementara</dt>
                                <dd class="text-indigo-600 dark:text-indigo-400">{{ formatIDR(cart.estimated_total) }}</dd>
                            </div>
                        </dl>

                        <Link
                            :href="route('checkout.index')"
                            :class="[
                                'flex w-full items-center justify-center gap-2 rounded-xl py-3 text-sm font-semibold text-white transition',
                                cart.selected_count > 0 ? 'bg-indigo-600 hover:bg-indigo-700' : 'pointer-events-none bg-slate-300',
                            ]"
                        >
                            Lanjut ke Checkout
                            <ArrowRight class="size-4" />
                        </Link>
                    </div>
                </aside>
            </div>
        </div>
    </StorefrontLayout>
</template>
