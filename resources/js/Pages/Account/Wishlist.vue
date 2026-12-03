<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Heart } from '@lucide/vue';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import ProductCard from '@/Components/ProductCard.vue';
import type { ProductCardItem } from '@/types';

defineProps<{
    products: ProductCardItem[];
}>();
</script>

<template>
    <StorefrontLayout>
        <Head title="Wishlist Saya" />

        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
            <h1 class="text-2xl font-bold">Wishlist Produk Elektronik ({{ products.length }})</h1>

            <div
                v-if="products.length === 0"
                class="mt-6 rounded-3xl border border-dashed border-slate-300 bg-white p-14 text-center dark:border-slate-700 dark:bg-slate-900"
            >
                <Heart class="mx-auto size-12 text-slate-300" />
                <p class="mt-4 text-base font-bold">Belum ada produk favorit di wishlist</p>
                <Link :href="route('catalog.index')" class="mt-4 inline-flex rounded-xl bg-indigo-600 px-5 py-2.5 text-xs font-semibold text-white">
                    Jelajahi Katalog
                </Link>
            </div>

            <div v-else class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                <ProductCard v-for="p in products" :key="p.id" :product="p" />
            </div>
        </div>
    </StorefrontLayout>
</template>
