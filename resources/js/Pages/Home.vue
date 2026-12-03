<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowRight,
    BadgeCheck,
    BatteryCharging,
    Camera,
    Check,
    Copy,
    Cpu,
    Headphones,
    Keyboard,
    Laptop,
    Monitor,
    PackageCheck,
    ShieldCheck,
    Smartphone,
    Sparkles,
    Truck,
    Zap,
} from '@lucide/vue';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import ProductCard from '@/Components/ProductCard.vue';
import type { BrandItem, NavCategory, ProductCardItem } from '@/types';
import { formatIDR } from '@/utils/format';

interface FlashSaleItem {
    id: number;
    product_id: number;
    product_slug: string;
    product_name: string;
    variant_id: number;
    variant_name: string;
    brand_name: string;
    image_url: string;
    regular_price: number;
    flash_price: number;
    discount_percent: number;
    quota: number;
    sold_count: number;
}

interface FlashSale {
    id: number;
    title: string;
    banner_text: string | null;
    ends_at: string;
    items: FlashSaleItem[];
}

interface BundleData {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    bundle_price: number;
    regular_total: number;
    savings: number;
    items: Array<{
        product_variant_id: number;
        product_name: string;
        product_slug: string;
        variant_name: string;
        image_url: string;
        quantity: number;
    }>;
}

interface VoucherCard {
    id: number;
    code: string;
    name: string;
    description: string | null;
    discount_type: string;
    discount_value: number;
    min_purchase_amount: number;
}

const props = defineProps<{
    categories: NavCategory[];
    brands: BrandItem[];
    featuredProducts: ProductCardItem[];
    bestSellers: ProductCardItem[];
    flashSale: FlashSale | null;
    bundles: BundleData[];
    vouchers: VoucherCard[];
}>();

const countdown = ref({ hours: '00', minutes: '00', seconds: '00' });
const copiedCode = ref<string | null>(null);
let timer: number | null = null;

function updateCountdown(): void {
    if (!props.flashSale) {
        return;
    }
    const diff = Math.max(0, new Date(props.flashSale.ends_at).getTime() - Date.now());
    const h = Math.floor(diff / 3600000);
    const m = Math.floor((diff % 3600000) / 60000);
    const s = Math.floor((diff % 60000) / 1000);
    countdown.value = {
        hours: String(h).padStart(2, '0'),
        minutes: String(m).padStart(2, '0'),
        seconds: String(s).padStart(2, '0'),
    };
}

function categoryIcon(icon: string) {
    const map: Record<string, unknown> = {
        laptop: Laptop,
        smartphone: Smartphone,
        headphones: Headphones,
        monitor: Monitor,
        cpu: Cpu,
        keyboard: Keyboard,
        camera: Camera,
        'battery-charging': BatteryCharging,
    };
    return map[icon] ?? Cpu;
}

async function copyVoucher(code: string): Promise<void> {
    try {
        await navigator.clipboard.writeText(code);
        copiedCode.value = code;
        window.setTimeout(() => {
            if (copiedCode.value === code) {
                copiedCode.value = null;
            }
        }, 2000);
    } catch {
        // Fallback ignore
    }
}

function addBundle(bundleId: number): void {
    router.post(route('cart.bundles.store', { bundle: bundleId }));
}

function addFlashItem(variantId: number): void {
    router.post(route('cart.items.store'), { product_variant_id: variantId, quantity: 1 }, { preserveScroll: true });
}

onMounted(() => {
    updateCountdown();
    timer = window.setInterval(updateCountdown, 1000);
});

onBeforeUnmount(() => {
    if (timer !== null) {
        window.clearInterval(timer);
    }
});
</script>

<template>
    <StorefrontLayout>
        <Head title="Pusat Elektronik Flagship Bergaransi Resmi" />

        <!-- Hero Section -->
        <section class="relative overflow-hidden bg-slate-950 text-white">
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_top_right,_rgba(99,102,241,0.32),_transparent_55%),radial-gradient(circle_at_bottom_left,_rgba(16,185,129,0.18),_transparent_45%)]" />
            <div class="relative mx-auto grid max-w-7xl items-center gap-10 px-4 py-14 sm:px-6 lg:grid-cols-12 lg:py-20">
                <div class="lg:col-span-7">
                    <span class="inline-flex items-center gap-2 rounded-full border border-indigo-400/30 bg-indigo-500/10 px-3.5 py-1 text-xs font-semibold text-indigo-300">
                        <Sparkles class="size-3.5" />
                        Voltara Flagship Tech Store • Edisi 2026
                    </span>
                    <h1 class="mt-4 text-3xl font-bold tracking-tight text-white sm:text-5xl">
                        Upgrade Setup Elektronik Anda dengan Perangkat <span class="text-indigo-400">Bergaransi Resmi</span>.
                    </h1>
                    <p class="mt-4 max-w-2xl text-base leading-relaxed text-slate-300">
                        Dari workstation M4 Pro, layar OLED 240Hz, hingga periferal esports custom. Lengkap dengan perbandingan spesifikasi teknis, pencatatan Serial Number otomatis, cicilan 0%, dan klaim RMA terpadu.
                    </p>
                    <div class="mt-7 flex flex-wrap gap-3">
                        <Link
                            :href="route('catalog.index')"
                            class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-indigo-600/30 transition hover:bg-indigo-500"
                        >
                            Jelajahi Katalog
                            <ArrowRight class="size-4" />
                        </Link>
                        <Link
                            :href="route('compare.index')"
                            class="inline-flex items-center gap-2 rounded-xl border border-slate-700 bg-slate-900/80 px-5 py-3 text-sm font-semibold text-slate-200 transition hover:border-slate-500 hover:bg-slate-800"
                        >
                            Bandingkan Spesifikasi
                        </Link>
                    </div>

                    <div class="mt-8 grid grid-cols-3 gap-4 border-t border-slate-800 pt-6 text-xs text-slate-300 sm:max-w-lg">
                        <div class="flex items-center gap-2">
                            <ShieldCheck class="size-5 shrink-0 text-emerald-400" />
                            <span>Garansi Resmi & Catat SN</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <Truck class="size-5 shrink-0 text-sky-400" />
                            <span>Asuransi & Packing Kayu</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <PackageCheck class="size-5 shrink-0 text-indigo-400" />
                            <span>Klaim RMA Online</span>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-5">
                    <div class="rounded-3xl border border-white/10 bg-slate-900/80 p-5 shadow-2xl backdrop-blur">
                        <div class="grid grid-cols-2 gap-3">
                            <Link
                                v-for="item in featuredProducts.slice(0, 4)"
                                :key="item.id"
                                :href="route('catalog.show', { product: item.slug })"
                                class="group rounded-2xl border border-slate-800 bg-slate-950/80 p-3 transition hover:border-indigo-500/60"
                            >
                                <img :src="item.image_url" :alt="item.name" class="aspect-[4/3] w-full rounded-xl object-cover" />
                                <p class="mt-2 truncate text-xs font-semibold text-slate-100 group-hover:text-indigo-300">{{ item.name }}</p>
                                <p class="mt-0.5 text-xs font-bold text-indigo-400">{{ formatIDR(item.price) }}</p>
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Categories Grid -->
        <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6">
            <div class="mb-6 flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-bold text-slate-900 dark:text-white">Kategori Elektronik</h2>
                    <p class="text-sm text-slate-500 dark:text-slate-400">Temukan perangkat sesuai kebutuhan komputasi, gaming, maupun audio Anda.</p>
                </div>
                <Link :href="route('catalog.index')" class="text-sm font-semibold text-indigo-600 hover:underline dark:text-indigo-400">
                    Lihat Semua
                </Link>
            </div>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-8">
                <Link
                    v-for="cat in categories"
                    :key="cat.id"
                    :href="route('catalog.index', { category: cat.slug })"
                    class="flex flex-col items-center rounded-2xl border border-slate-200 bg-white p-4 text-center transition hover:-translate-y-0.5 hover:border-indigo-400 hover:shadow-md dark:border-slate-800 dark:bg-slate-900"
                >
                    <div class="flex size-11 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-400">
                        <component :is="categoryIcon(cat.icon)" class="size-5" />
                    </div>
                    <span class="mt-3 text-xs font-semibold text-slate-800 dark:text-slate-100">{{ cat.name }}</span>
                    <span class="mt-0.5 text-[11px] text-slate-400">{{ cat.products_count ?? 0 }} unit</span>
                </Link>
            </div>
        </section>

        <!-- Live Flash Sale -->
        <section v-if="flashSale && flashSale.items.length > 0" class="mx-auto max-w-7xl px-4 pb-12 sm:px-6">
            <div class="rounded-3xl border border-rose-500/20 bg-gradient-to-br from-rose-600 via-rose-700 to-slate-900 p-6 text-white shadow-xl sm:p-8">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <div class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-xs font-bold uppercase">
                            <Zap class="size-4 text-amber-300" />
                            {{ flashSale.title }}
                        </div>
                        <p class="mt-2 text-sm text-rose-100">{{ flashSale.banner_text }}</p>
                    </div>
                    <div class="flex items-center gap-2 font-mono text-sm font-bold">
                        <span class="text-xs font-sans font-medium text-rose-100">Berakhir dalam:</span>
                        <span class="rounded-lg bg-slate-950/70 px-2.5 py-1.5">{{ countdown.hours }}</span>:
                        <span class="rounded-lg bg-slate-950/70 px-2.5 py-1.5">{{ countdown.minutes }}</span>:
                        <span class="rounded-lg bg-slate-950/70 px-2.5 py-1.5">{{ countdown.seconds }}</span>
                    </div>
                </div>

                <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div
                        v-for="item in flashSale.items"
                        :key="item.id"
                        class="flex flex-col rounded-2xl bg-white p-4 text-slate-900 shadow-lg dark:bg-slate-900 dark:text-slate-100"
                    >
                        <Link :href="route('catalog.show', { product: item.product_slug })" class="relative block overflow-hidden rounded-xl bg-slate-100 dark:bg-slate-950">
                            <img :src="item.image_url" :alt="item.product_name" class="aspect-[4/3] w-full object-cover" />
                            <span class="absolute top-2 left-2 rounded-full bg-rose-600 px-2 py-0.5 text-xs font-bold text-white">
                                -{{ item.discount_percent }}%
                            </span>
                        </Link>
                        <span class="mt-3 text-[11px] font-semibold text-indigo-600 uppercase dark:text-indigo-400">{{ item.brand_name }}</span>
                        <Link :href="route('catalog.show', { product: item.product_slug })" class="line-clamp-1 text-sm font-bold hover:text-indigo-600">
                            {{ item.product_name }}
                        </Link>
                        <span class="text-xs text-slate-500">{{ item.variant_name }}</span>

                        <div class="mt-3 flex items-baseline gap-2">
                            <span class="text-lg font-extrabold text-rose-600 dark:text-rose-400">{{ formatIDR(item.flash_price) }}</span>
                            <span class="text-xs text-slate-400 line-through">{{ formatIDR(item.regular_price) }}</span>
                        </div>

                        <div class="mt-2">
                            <div class="flex justify-between text-[11px] font-medium text-slate-500">
                                <span>Terjual {{ item.sold_count }}/{{ item.quota }}</span>
                                <span>{{ Math.round((item.sold_count / item.quota) * 100) }}%</span>
                            </div>
                            <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-rose-100 dark:bg-slate-800">
                                <div
                                    class="h-full rounded-full bg-rose-600"
                                    :style="{ width: `${Math.min(100, (item.sold_count / item.quota) * 100)}%` }"
                                />
                            </div>
                        </div>

                        <button
                            type="button"
                            class="mt-4 w-full rounded-xl bg-rose-600 py-2 text-xs font-semibold text-white transition hover:bg-rose-700"
                            @click="addFlashItem(item.variant_id)"
                        >
                            Sikat Flash Deal
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <!-- Vouchers Strip -->
        <section v-if="vouchers.length > 0" class="mx-auto max-w-7xl px-4 pb-12 sm:px-6">
            <h2 class="mb-4 text-lg font-bold">Klaim Kode Voucher Belanja</h2>
            <div class="grid gap-4 md:grid-cols-3">
                <div
                    v-for="v in vouchers"
                    :key="v.id"
                    class="flex items-center justify-between gap-4 rounded-2xl border border-dashed border-indigo-300 bg-indigo-50/70 p-4 dark:border-indigo-800 dark:bg-indigo-950/30"
                >
                    <div>
                        <span class="inline-block rounded-md bg-indigo-600 px-2 py-0.5 font-mono text-xs font-bold text-white">{{ v.code }}</span>
                        <h3 class="mt-1.5 text-sm font-bold text-slate-900 dark:text-white">{{ v.name }}</h3>
                        <p class="mt-0.5 text-xs text-slate-600 dark:text-slate-300">{{ v.description }}</p>
                    </div>
                    <button
                        type="button"
                        class="inline-flex shrink-0 items-center gap-1.5 rounded-xl border border-indigo-300 bg-white px-3 py-2 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-600 hover:text-white dark:border-indigo-700 dark:bg-slate-900 dark:text-indigo-300"
                        @click="copyVoucher(v.code)"
                    >
                        <Check v-if="copiedCode === v.code" class="size-3.5 text-emerald-500" />
                        <Copy v-else class="size-3.5" />
                        {{ copiedCode === v.code ? 'Tersalin' : 'Salin' }}
                    </button>
                </div>
            </div>
        </section>

        <!-- Featured Products -->
        <section class="mx-auto max-w-7xl px-4 pb-12 sm:px-6">
            <div class="mb-6 flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-bold text-slate-900 dark:text-white">Produk Unggulan Pilihan Teknisi</h2>
                    <p class="text-sm text-slate-500 dark:text-slate-400">Performa terbaik untuk kerja, coding, desain, dan gaming.</p>
                </div>
                <Link :href="route('catalog.index')" class="text-sm font-semibold text-indigo-600 hover:underline dark:text-indigo-400">
                    Semua Katalog
                </Link>
            </div>
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                <ProductCard v-for="product in featuredProducts" :key="product.id" :product="product" />
            </div>
        </section>

        <!-- Tech Bundles -->
        <section v-if="bundles.length > 0" class="mx-auto max-w-7xl px-4 pb-12 sm:px-6">
            <div class="rounded-3xl border border-slate-200 bg-white p-6 sm:p-8 dark:border-slate-800 dark:bg-slate-900">
                <div class="mb-6 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="text-xs font-bold tracking-wider text-emerald-600 uppercase dark:text-emerald-400">Paket Hemat Bundle</span>
                        <h2 class="text-xl font-bold">Kombinasi Setup Siap Pakai</h2>
                    </div>
                </div>
                <div class="grid gap-6">
                    <div
                        v-for="bundle in bundles"
                        :key="bundle.id"
                        class="flex flex-col justify-between gap-6 rounded-2xl border border-slate-200 bg-slate-50 p-5 lg:flex-row lg:items-center dark:border-slate-800 dark:bg-slate-950"
                    >
                        <div class="flex-1">
                            <h3 class="text-lg font-bold">{{ bundle.name }}</h3>
                            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ bundle.description }}</p>
                            <div class="mt-4 flex flex-wrap gap-3">
                                <Link
                                    v-for="item in bundle.items"
                                    :key="item.product_variant_id"
                                    :href="route('catalog.show', { product: item.product_slug })"
                                    class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white p-2.5 pr-4 dark:border-slate-800 dark:bg-slate-900"
                                >
                                    <img :src="item.image_url" :alt="item.product_name" class="size-12 rounded-lg object-cover" />
                                    <div>
                                        <p class="text-xs font-semibold">{{ item.product_name }}</p>
                                        <p class="text-[11px] text-slate-500">{{ item.variant_name }} × {{ item.quantity }}</p>
                                    </div>
                                </Link>
                            </div>
                        </div>
                        <div class="shrink-0 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-right dark:border-emerald-900 dark:bg-emerald-950/40">
                            <p class="text-xs text-slate-500 line-through">{{ formatIDR(bundle.regular_total) }}</p>
                            <p class="text-2xl font-extrabold text-emerald-700 dark:text-emerald-300">{{ formatIDR(bundle.bundle_price) }}</p>
                            <p class="text-xs font-semibold text-emerald-600 dark:text-emerald-400">Hemat {{ formatIDR(bundle.savings) }}</p>
                            <button
                                type="button"
                                class="mt-3 w-full rounded-xl bg-emerald-600 px-5 py-2.5 text-xs font-semibold text-white transition hover:bg-emerald-700"
                                @click="addBundle(bundle.id)"
                            >
                                Beli Paket Bundle
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Official Brands -->
        <section class="mx-auto max-w-7xl px-4 pb-6 sm:px-6">
            <h2 class="mb-4 text-lg font-bold">Merek Resmi Partner Voltara</h2>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-8">
                <Link
                    v-for="brand in brands"
                    :key="brand.id"
                    :href="route('catalog.index', { 'brand[]': brand.slug })"
                    class="flex flex-col items-center justify-center rounded-2xl border border-slate-200 bg-white px-3 py-4 text-center transition hover:border-indigo-400 dark:border-slate-800 dark:bg-slate-900"
                >
                    <span class="flex items-center gap-1 text-sm font-bold text-slate-800 dark:text-slate-100">
                        {{ brand.name }}
                        <BadgeCheck v-if="brand.is_official" class="size-3.5 text-indigo-500" />
                    </span>
                    <span class="mt-1 text-[11px] text-slate-400">{{ brand.products_count ?? 0 }} produk</span>
                </Link>
            </div>
        </section>
    </StorefrontLayout>
</template>
