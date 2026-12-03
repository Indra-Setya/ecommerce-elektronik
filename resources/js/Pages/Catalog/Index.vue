<script setup lang="ts">
import { reactive } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Filter, RotateCcw, Search, SlidersHorizontal } from '@lucide/vue';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import ProductCard from '@/Components/ProductCard.vue';
import type { BrandItem, NavCategory, Paginated, ProductCardItem } from '@/types';

const props = defineProps<{
    products: Paginated<ProductCardItem>;
    categories: NavCategory[];
    brands: BrandItem[];
    filters: {
        q: string;
        category: string;
        brand: string[];
        min_price: number | null;
        max_price: number | null;
        in_stock: boolean;
        flash_sale: boolean;
        sort: string;
    };
}>();

const form = reactive({
    q: props.filters.q || '',
    category: props.filters.category || '',
    brand: [...(props.filters.brand || [])],
    min_price: props.filters.min_price ?? '',
    max_price: props.filters.max_price ?? '',
    in_stock: props.filters.in_stock,
    flash_sale: props.filters.flash_sale,
    sort: props.filters.sort || 'popular',
});

function applyFilters(): void {
    router.get(
        route('catalog.index'),
        {
            q: form.q || undefined,
            category: form.category || undefined,
            brand: form.brand.length > 0 ? form.brand : undefined,
            min_price: form.min_price !== '' ? form.min_price : undefined,
            max_price: form.max_price !== '' ? form.max_price : undefined,
            in_stock: form.in_stock ? 1 : undefined,
            flash_sale: form.flash_sale ? 1 : undefined,
            sort: form.sort !== 'popular' ? form.sort : undefined,
        },
        { preserveState: true, preserveScroll: true },
    );
}

function toggleBrand(slug: string): void {
    const idx = form.brand.indexOf(slug);
    if (idx === -1) {
        form.brand.push(slug);
    } else {
        form.brand.splice(idx, 1);
    }
    applyFilters();
}

function resetFilters(): void {
    form.q = '';
    form.category = '';
    form.brand = [];
    form.min_price = '';
    form.max_price = '';
    form.in_stock = false;
    form.flash_sale = false;
    form.sort = 'popular';
    router.get(route('catalog.index'));
}
</script>

<template>
    <StorefrontLayout>
        <Head title="Katalog Elektronik" />

        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
            <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Katalog Perangkat Elektronik</h1>
                    <p class="text-sm text-slate-500 dark:text-slate-400">
                        Menampilkan <strong>{{ products.total }}</strong> produk resmi terkurasi.
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <label for="sort-select" class="text-xs font-semibold text-slate-500">Urutkan:</label>
                    <select
                        id="sort-select"
                        v-model="form.sort"
                        class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-medium dark:border-slate-700 dark:bg-slate-900"
                        @change="applyFilters"
                    >
                        <option value="popular">Terlaris</option>
                        <option value="newest">Terbaru</option>
                        <option value="price_asc">Harga Terendah</option>
                        <option value="price_desc">Harga Tertinggi</option>
                        <option value="rating">Rating Tertinggi</option>
                    </select>
                </div>
            </div>

            <div class="grid gap-8 lg:grid-cols-12">
                <!-- Sidebar Filter -->
                <aside class="lg:col-span-3">
                    <div class="space-y-6 rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-slate-800">
                            <h2 class="flex items-center gap-2 text-sm font-bold">
                                <SlidersHorizontal class="size-4 text-indigo-600" />
                                Filter Cerdas
                            </h2>
                            <button
                                type="button"
                                class="inline-flex items-center gap-1 text-xs font-medium text-slate-500 hover:text-indigo-600"
                                @click="resetFilters"
                            >
                                <RotateCcw class="size-3.5" />
                                Reset
                            </button>
                        </div>

                        <form @submit.prevent="applyFilters">
                            <label class="mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300">Kata Kunci</label>
                            <div class="relative">
                                <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                                <input
                                    v-model="form.q"
                                    type="search"
                                    placeholder="Nama, SKU, spek..."
                                    class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2 pr-3 pl-9 text-sm dark:border-slate-700 dark:bg-slate-800"
                                />
                            </div>
                        </form>

                        <div>
                            <h3 class="mb-2 text-xs font-semibold tracking-wider text-slate-500 uppercase">Kategori</h3>
                            <div class="space-y-1">
                                <button
                                    type="button"
                                    :class="[
                                        'block w-full rounded-lg px-2.5 py-1.5 text-left text-xs font-medium transition',
                                        form.category === ''
                                            ? 'bg-indigo-50 font-semibold text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300'
                                            : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800',
                                    ]"
                                    @click="
                                        form.category = '';
                                        applyFilters();
                                    "
                                >
                                    Semua Kategori
                                </button>
                                <button
                                    v-for="cat in categories"
                                    :key="cat.id"
                                    type="button"
                                    :class="[
                                        'block w-full rounded-lg px-2.5 py-1.5 text-left text-xs font-medium transition',
                                        form.category === cat.slug
                                            ? 'bg-indigo-50 font-semibold text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300'
                                            : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800',
                                    ]"
                                    @click="
                                        form.category = cat.slug;
                                        applyFilters();
                                    "
                                >
                                    {{ cat.name }}
                                </button>
                            </div>
                        </div>

                        <div>
                            <h3 class="mb-2 text-xs font-semibold tracking-wider text-slate-500 uppercase">Merek</h3>
                            <div class="space-y-1.5">
                                <label
                                    v-for="b in brands"
                                    :key="b.id"
                                    class="flex cursor-pointer items-center gap-2 text-xs text-slate-700 dark:text-slate-300"
                                >
                                    <input
                                        type="checkbox"
                                        :checked="form.brand.includes(b.slug)"
                                        class="rounded border-slate-300 text-indigo-600"
                                        @change="toggleBrand(b.slug)"
                                    />
                                    <span>{{ b.name }}</span>
                                </label>
                            </div>
                        </div>

                        <div>
                            <h3 class="mb-2 text-xs font-semibold tracking-wider text-slate-500 uppercase">Rentang Harga (Rp)</h3>
                            <div class="grid grid-cols-2 gap-2">
                                <input
                                    v-model="form.min_price"
                                    type="number"
                                    min="0"
                                    placeholder="Min"
                                    class="rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-800"
                                />
                                <input
                                    v-model="form.max_price"
                                    type="number"
                                    min="0"
                                    placeholder="Maks"
                                    class="rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-800"
                                />
                            </div>
                            <button
                                type="button"
                                class="mt-2 flex w-full items-center justify-center gap-1.5 rounded-xl bg-slate-900 py-2 text-xs font-semibold text-white transition hover:bg-indigo-600 dark:bg-indigo-600"
                                @click="applyFilters"
                            >
                                <Filter class="size-3.5" />
                                Terapkan Harga
                            </button>
                        </div>

                        <div class="space-y-2 border-t border-slate-100 pt-4 dark:border-slate-800">
                            <label class="flex cursor-pointer items-center gap-2 text-xs font-medium">
                                <input v-model="form.in_stock" type="checkbox" @change="applyFilters" />
                                <span>Hanya Stok Tersedia</span>
                            </label>
                            <label class="flex cursor-pointer items-center gap-2 text-xs font-medium">
                                <input v-model="form.flash_sale" type="checkbox" @change="applyFilters" />
                                <span>Sedang Flash Deal</span>
                            </label>
                        </div>
                    </div>
                </aside>

                <!-- Product Grid -->
                <div class="lg:col-span-9">
                    <div v-if="products.data.length === 0" class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center dark:border-slate-700 dark:bg-slate-900">
                        <p class="text-base font-semibold">Tidak ada produk yang cocok dengan filter Anda.</p>
                        <p class="mt-1 text-sm text-slate-500">Coba ubah kata kunci atau reset filter pencarian.</p>
                        <button
                            type="button"
                            class="mt-4 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white"
                            @click="resetFilters"
                        >
                            Tampilkan Semua Produk
                        </button>
                    </div>

                    <div v-else class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                        <ProductCard v-for="product in products.data" :key="product.id" :product="product" />
                    </div>

                    <!-- Pagination -->
                    <div v-if="products.last_page > 1" class="mt-8 flex flex-wrap justify-center gap-1.5">
                        <template v-for="link in products.links" :key="link.label">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                :class="[
                                    'rounded-lg border px-3 py-1.5 text-xs font-semibold transition',
                                    link.active
                                        ? 'border-indigo-600 bg-indigo-600 text-white'
                                        : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200',
                                ]"
                            >
                                <span v-html="link.label" />
                            </Link>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </StorefrontLayout>
</template>
