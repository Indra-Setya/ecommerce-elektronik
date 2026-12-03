<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { GitCompareArrows, ShieldCheck, ShoppingCart, Star, Trash2 } from '@lucide/vue';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import type { ProductCardItem } from '@/types';
import { formatIDR } from '@/utils/format';

interface SpecRow {
    spec_key: string;
    all_equal: boolean;
    values: string[];
}

const props = defineProps<{
    products: ProductCardItem[];
    specMatrix: SpecRow[];
}>();

const onlyDifferences = ref(false);

const visibleMatrix = computed(() =>
    onlyDifferences.value ? props.specMatrix.filter((row) => !row.all_equal) : props.specMatrix,
);

function removeProduct(id: number): void {
    router.post(route('compare.toggle', { product: id }), {}, { preserveScroll: true });
}

function clearAll(): void {
    router.post(route('compare.clear'));
}

function addToCart(variantId: number | null): void {
    if (!variantId) {
        return;
    }
    router.post(route('cart.items.store'), { product_variant_id: variantId, quantity: 1 }, { preserveScroll: true });
}
</script>

<template>
    <StorefrontLayout>
        <Head title="Bandingkan Spesifikasi Elektronik" />

        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
            <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="flex items-center gap-2 text-2xl font-bold">
                        <GitCompareArrows class="size-6 text-indigo-600" />
                        Perbandingan Spesifikasi Teknis
                    </h1>
                    <p class="text-sm text-slate-500">Bandingkan hingga 4 perangkat elektronik secara berdampingan.</p>
                </div>

                <div v-if="products.length > 0" class="flex items-center gap-4">
                    <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold">
                        <input v-model="onlyDifferences" type="checkbox" />
                        <span>Sorot Perbedaan Saja</span>
                    </label>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 dark:border-rose-900 dark:hover:bg-rose-950/40"
                        @click="clearAll"
                    >
                        <Trash2 class="size-3.5" />
                        Kosongkan
                    </button>
                </div>
            </div>

            <div
                v-if="products.length === 0"
                class="rounded-3xl border border-dashed border-slate-300 bg-white p-14 text-center dark:border-slate-700 dark:bg-slate-900"
            >
                <GitCompareArrows class="mx-auto size-12 text-slate-300 dark:text-slate-700" />
                <h2 class="mt-4 text-lg font-bold">Belum ada produk untuk dibandingkan</h2>
                <p class="mt-1 text-sm text-slate-500">Klik tombol ikon panah komparasi pada kartu produk di katalog.</p>
                <Link
                    :href="route('catalog.index')"
                    class="mt-5 inline-flex rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white"
                >
                    Pilih Produk di Katalog
                </Link>
            </div>

            <div v-else class="overflow-x-auto rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <table class="w-full min-w-[680px] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-800">
                            <th class="w-52 p-5 align-top text-xs font-bold tracking-wider text-slate-500 uppercase">Perangkat</th>
                            <th v-for="p in products" :key="p.id" class="min-w-56 p-5 align-top">
                                <div class="relative">
                                    <button
                                        type="button"
                                        class="absolute top-2 right-2 rounded-lg bg-slate-900/70 p-1.5 text-white hover:bg-rose-600"
                                        title="Hapus"
                                        @click="removeProduct(p.id)"
                                    >
                                        <Trash2 class="size-3.5" />
                                    </button>
                                    <img :src="p.image_url" :alt="p.name" class="aspect-[4/3] w-full rounded-2xl object-cover" />
                                    <span class="mt-3 block text-[11px] font-bold text-indigo-600 uppercase dark:text-indigo-400">
                                        {{ p.brand.name }}
                                    </span>
                                    <Link :href="route('catalog.show', { product: p.slug })" class="mt-0.5 block font-bold hover:text-indigo-600">
                                        {{ p.name }}
                                    </Link>
                                    <p class="mt-2 text-lg font-extrabold text-slate-900 dark:text-white">{{ formatIDR(p.price) }}</p>
                                    <button
                                        type="button"
                                        class="mt-3 flex w-full items-center justify-center gap-1.5 rounded-xl bg-indigo-600 py-2 text-xs font-semibold text-white hover:bg-indigo-700"
                                        @click="addToCart(p.default_variant_id)"
                                    >
                                        <ShoppingCart class="size-3.5" />
                                        Masukkan Keranjang
                                    </button>
                                </div>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <tr>
                            <th class="bg-slate-50 px-5 py-3 text-xs font-semibold text-slate-500 dark:bg-slate-950">Garansi Resmi</th>
                            <td v-for="p in products" :key="p.id" class="px-5 py-3 text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                                <span class="inline-flex items-center gap-1">
                                    <ShieldCheck class="size-4" />
                                    {{ p.warranty_months }} Bulan
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <th class="bg-slate-50 px-5 py-3 text-xs font-semibold text-slate-500 dark:bg-slate-950">Rating Pembeli</th>
                            <td v-for="p in products" :key="p.id" class="px-5 py-3 text-xs font-semibold">
                                <span class="inline-flex items-center gap-1">
                                    <Star class="size-3.5 fill-amber-400 text-amber-400" />
                                    {{ p.rating_avg.toFixed(1) }} ({{ p.review_count }} ulasan)
                                </span>
                            </td>
                        </tr>
                        <tr
                            v-for="row in visibleMatrix"
                            :key="row.spec_key"
                            :class="!row.all_equal ? 'bg-indigo-50/30 dark:bg-indigo-950/20' : ''"
                        >
                            <th class="bg-slate-50 px-5 py-3 text-xs font-semibold text-slate-600 dark:bg-slate-950 dark:text-slate-300">
                                {{ row.spec_key }}
                            </th>
                            <td v-for="(val, idx) in row.values" :key="idx" class="px-5 py-3 text-xs font-medium text-slate-800 dark:text-slate-200">
                                {{ val }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </StorefrontLayout>
</template>
