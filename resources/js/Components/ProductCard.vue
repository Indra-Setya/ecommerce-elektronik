<script setup lang="ts">
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { GitCompareArrows, Heart, ShieldCheck, ShoppingCart, Star, Zap } from '@lucide/vue';
import type { ProductCardItem, SharedPageProps } from '@/types';
import { formatIDR } from '@/utils/format';

const props = defineProps<{
    product: ProductCardItem;
}>();

const page = usePage<SharedPageProps>();

const isWishlisted = computed(() => page.props.wishlistIds.includes(props.product.id));
const isCompared = computed(() => page.props.compareIds.includes(props.product.id));

function addToCart(): void {
    if (!props.product.default_variant_id) {
        return;
    }
    router.post(
        route('cart.items.store'),
        {
            product_variant_id: props.product.default_variant_id,
            quantity: 1,
        },
        { preserveScroll: true },
    );
}

function toggleWishlist(): void {
    if (!page.props.auth.user) {
        router.visit(route('login'));
        return;
    }
    router.post(route('wishlist.toggle', { product: props.product.id }), {}, { preserveScroll: true });
}

function toggleCompare(): void {
    router.post(route('compare.toggle', { product: props.product.id }), {}, { preserveScroll: true });
}
</script>

<template>
    <article
        class="group relative flex flex-col overflow-hidden rounded-2xl border border-slate-200/90 bg-white transition duration-200 hover:-translate-y-0.5 hover:border-indigo-400/70 hover:shadow-xl hover:shadow-indigo-500/10 dark:border-slate-800 dark:bg-slate-900/90 dark:hover:border-indigo-500/50"
    >
        <div class="relative aspect-[4/3] overflow-hidden bg-slate-100 dark:bg-slate-950">
            <Link :href="route('catalog.show', { product: product.slug })" class="block h-full w-full">
                <img
                    :src="product.image_url"
                    :alt="product.name"
                    class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                />
            </Link>

            <div class="absolute top-3 left-3 flex flex-wrap gap-1.5">
                <span
                    v-if="product.is_flash_sale"
                    class="inline-flex items-center gap-1 rounded-full bg-rose-600 px-2.5 py-1 text-xs font-semibold text-white shadow-sm"
                >
                    <Zap class="size-3.5" />
                    Flash Deal
                </span>
                <span
                    v-else-if="product.discount_percent > 0"
                    class="rounded-full bg-amber-500 px-2.5 py-1 text-xs font-bold text-slate-950"
                >
                    -{{ product.discount_percent }}%
                </span>
            </div>

            <div class="absolute top-3 right-3 flex flex-col gap-1.5">
                <button
                    type="button"
                    :title="isWishlisted ? 'Hapus dari Wishlist' : 'Simpan ke Wishlist'"
                    :class="[
                        'flex size-8 items-center justify-center rounded-full border backdrop-blur transition',
                        isWishlisted
                            ? 'border-rose-500 bg-rose-500 text-white'
                            : 'border-white/20 bg-slate-900/70 text-white hover:bg-rose-500',
                    ]"
                    @click.prevent="toggleWishlist"
                >
                    <Heart class="size-4" :class="{ 'fill-current': isWishlisted }" />
                </button>
                <button
                    type="button"
                    :title="isCompared ? 'Hapus dari Bandingkan' : 'Bandingkan Spesifikasi'"
                    :class="[
                        'flex size-8 items-center justify-center rounded-full border backdrop-blur transition',
                        isCompared
                            ? 'border-indigo-500 bg-indigo-600 text-white'
                            : 'border-white/20 bg-slate-900/70 text-white hover:bg-indigo-600',
                    ]"
                    @click.prevent="toggleCompare"
                >
                    <GitCompareArrows class="size-4" />
                </button>
            </div>
        </div>

        <div class="flex flex-1 flex-col p-4">
            <div class="mb-1.5 flex items-center justify-between gap-2 text-xs">
                <span class="font-semibold tracking-wide text-indigo-600 uppercase dark:text-indigo-400">
                    {{ product.brand.name }}
                </span>
                <span class="inline-flex items-center gap-1 text-emerald-600 dark:text-emerald-400">
                    <ShieldCheck class="size-3.5" />
                    {{ product.warranty_months }} Bln
                </span>
            </div>

            <Link
                :href="route('catalog.show', { product: product.slug })"
                class="line-clamp-2 text-sm font-semibold text-slate-900 transition hover:text-indigo-600 dark:text-slate-100 dark:hover:text-indigo-400"
            >
                {{ product.name }}
            </Link>

            <div v-if="product.highlights.length > 0" class="mt-2 flex flex-wrap gap-1">
                <span
                    v-for="spec in product.highlights.slice(0, 2)"
                    :key="spec.key"
                    class="max-w-full truncate rounded-md bg-slate-100 px-2 py-0.5 text-[11px] text-slate-600 dark:bg-slate-800 dark:text-slate-300"
                >
                    {{ spec.value }}
                </span>
            </div>

            <div class="mt-auto pt-3">
                <div class="flex items-baseline gap-2">
                    <span class="text-lg font-bold text-slate-900 dark:text-white">
                        {{ formatIDR(product.price) }}
                    </span>
                    <span
                        v-if="product.original_price && product.original_price > product.price"
                        class="text-xs text-slate-400 line-through"
                    >
                        {{ formatIDR(product.original_price) }}
                    </span>
                </div>

                <div class="mt-2 flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                    <span class="inline-flex items-center gap-1">
                        <Star class="size-3.5 fill-amber-400 text-amber-400" />
                        <strong class="text-slate-700 dark:text-slate-200">{{ product.rating_avg.toFixed(1) }}</strong>
                        <span>({{ product.review_count }})</span>
                    </span>
                    <span>Terjual {{ product.sold_count }}</span>
                </div>

                <button
                    type="button"
                    :disabled="product.total_stock <= 0 || !product.default_variant_id"
                    class="mt-3 flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:bg-slate-300 dark:disabled:bg-slate-800"
                    @click="addToCart"
                >
                    <ShoppingCart class="size-4" />
                    {{ product.total_stock > 0 ? 'Tambah ke Keranjang' : 'Stok Habis' }}
                </button>
            </div>
        </div>
    </article>
</template>
