<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    BadgeCheck,
    CheckCircle2,
    CreditCard,
    GitCompareArrows,
    Heart,
    HelpCircle,
    MessageSquare,
    Minus,
    Plus,
    ShieldCheck,
    ShoppingCart,
    Star,
    Truck,
    Zap,
} from '@lucide/vue';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import ProductCard from '@/Components/ProductCard.vue';
import type { ProductCardItem, SharedPageProps } from '@/types';
import { formatIDR, formatWeight } from '@/utils/format';

interface VariantData {
    id: number;
    sku: string;
    name: string;
    attributes: Record<string, string>;
    price: number;
    regular_price: number;
    compare_at_price: number | null;
    is_flash_sale: boolean;
    flash_sale_ends_at: string | null;
    available_stock: number;
    is_default: boolean;
}

interface ProductDetail {
    id: number;
    name: string;
    slug: string;
    sku_prefix: string;
    short_description: string;
    description: string;
    warranty_months: number;
    warranty_type: string;
    condition: string;
    weight_grams: number;
    dimensions: string;
    rating_avg: number;
    review_count: number;
    sold_count: number;
    category: { id: number; name: string; slug: string };
    brand: { id: number; name: string; slug: string; country: string | null; warranty_support_info: string | null; is_official: boolean };
    images: Array<{ id: number; url: string; alt_text: string; is_primary: boolean }>;
    variants: VariantData[];
    spec_groups: Array<{
        group: string;
        items: Array<{ key: string; value: string; is_highlight: boolean }>;
    }>;
    reviews: Array<{
        id: number;
        user_name: string;
        rating: number;
        title: string;
        comment: string;
        pros: string[];
        cons: string[];
        is_verified_purchase: boolean;
        helpful_count: number;
        created_at: string;
    }>;
    questions: Array<{
        id: number;
        user_name: string;
        question: string;
        answer: string | null;
        answered_by: string | null;
        answered_at: string | null;
        created_at: string;
    }>;
}

const props = defineProps<{
    product: ProductDetail;
    canReview: boolean;
    relatedProducts: ProductCardItem[];
}>();

const page = usePage<SharedPageProps>();
const selectedImageIndex = ref(0);
const selectedVariantId = ref<number>(
    props.product.variants.find((v) => v.is_default)?.id ?? props.product.variants[0]?.id ?? 0,
);
const quantity = ref(1);
const activeTab = ref<'specs' | 'reviews' | 'qa'>('specs');

const selectedVariant = computed(
    () => props.product.variants.find((v) => v.id === selectedVariantId.value) ?? props.product.variants[0],
);

const isWishlisted = computed(() => page.props.wishlistIds.includes(props.product.id));
const isCompared = computed(() => page.props.compareIds.includes(props.product.id));

const reviewForm = useForm({
    rating: 5,
    title: '',
    comment: '',
    pros: '',
    cons: '',
});

const questionForm = useForm({
    question: '',
});

function addToCart(redirectToCheckout = false): void {
    if (!selectedVariant.value) {
        return;
    }
    router.post(
        route('cart.items.store'),
        {
            product_variant_id: selectedVariant.value.id,
            quantity: quantity.value,
        },
        {
            preserveScroll: !redirectToCheckout,
            onSuccess: () => {
                if (redirectToCheckout) {
                    router.visit(route('checkout.index'));
                }
            },
        },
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

function submitReview(): void {
    reviewForm.post(route('products.reviews.store', { product: props.product.id }), {
        preserveScroll: true,
        onSuccess: () => reviewForm.reset(),
    });
}

function submitQuestion(): void {
    questionForm.post(route('products.questions.store', { product: props.product.id }), {
        preserveScroll: true,
        onSuccess: () => questionForm.reset(),
    });
}
</script>

<template>
    <StorefrontLayout>
        <Head :title="product.name" />

        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
            <!-- Breadcrumb -->
            <nav aria-label="Breadcrumb" class="mb-6 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                <Link :href="route('home')" class="hover:text-indigo-600">Beranda</Link>
                <span>/</span>
                <Link :href="route('catalog.index', { category: product.category.slug })" class="hover:text-indigo-600">
                    {{ product.category.name }}
                </Link>
                <span>/</span>
                <span class="font-semibold text-slate-800 dark:text-slate-200">{{ product.name }}</span>
            </nav>

            <!-- Product Main Grid -->
            <div class="grid gap-8 lg:grid-cols-12">
                <!-- Gallery -->
                <div class="lg:col-span-5">
                    <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">
                        <div class="relative aspect-[4/3] overflow-hidden rounded-2xl bg-slate-100 dark:bg-slate-950">
                            <img
                                :src="product.images[selectedImageIndex]?.url ?? '/images/products/laptop.svg'"
                                :alt="product.name"
                                class="h-full w-full object-cover"
                            />
                            <span
                                v-if="selectedVariant?.is_flash_sale"
                                class="absolute top-3 left-3 inline-flex items-center gap-1 rounded-full bg-rose-600 px-3 py-1 text-xs font-bold text-white"
                            >
                                <Zap class="size-3.5" />
                                Flash Deal Aktif
                            </span>
                        </div>
                        <div v-if="product.images.length > 1" class="mt-3 flex gap-2 overflow-x-auto">
                            <button
                                v-for="(img, idx) in product.images"
                                :key="img.id"
                                type="button"
                                :class="[
                                    'size-16 shrink-0 overflow-hidden rounded-xl border-2',
                                    selectedImageIndex === idx ? 'border-indigo-600' : 'border-transparent',
                                ]"
                                @click="selectedImageIndex = idx"
                            >
                                <img :src="img.url" :alt="img.alt_text" class="h-full w-full object-cover" />
                            </button>
                        </div>
                    </div>

                    <!-- Warranty Info Card -->
                    <div class="mt-4 rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4 dark:border-emerald-900/60 dark:bg-emerald-950/30">
                        <div class="flex items-start gap-3">
                            <ShieldCheck class="mt-0.5 size-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                            <div class="text-xs">
                                <p class="font-bold text-emerald-900 dark:text-emerald-200">
                                    {{ product.warranty_type }} ({{ product.warranty_months }} Bulan)
                                </p>
                                <p class="mt-1 text-emerald-700 dark:text-emerald-300">
                                    {{ product.brand.warranty_support_info || 'Nomor Seri (SN/IMEI) dicatat otomatis pada invoice resmi Voltara untuk klaim RMA.' }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Purchase Info -->
                <div class="lg:col-span-7">
                    <div class="rounded-3xl border border-slate-200 bg-white p-6 sm:p-8 dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="inline-flex items-center gap-1 rounded-full bg-indigo-50 px-3 py-1 text-xs font-bold text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300">
                                    {{ product.brand.name }}
                                    <BadgeCheck v-if="product.brand.is_official" class="size-3.5" />
                                </span>
                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                    {{ product.condition === 'new' ? 'Baru & Segel' : 'Refurbished Resmi' }}
                                </span>
                            </div>
                            <span v-if="selectedVariant" class="font-mono text-xs text-slate-400">SKU: {{ selectedVariant.sku }}</span>
                        </div>

                        <h1 class="mt-3 text-2xl font-bold text-slate-900 sm:text-3xl dark:text-white">
                            {{ product.name }}
                        </h1>
                        <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ product.short_description }}</p>

                        <div class="mt-3 flex flex-wrap items-center gap-4 text-xs text-slate-500">
                            <span class="inline-flex items-center gap-1">
                                <Star class="size-4 fill-amber-400 text-amber-400" />
                                <strong class="text-slate-900 dark:text-white">{{ product.rating_avg.toFixed(1) }}</strong>
                                ({{ product.review_count }} ulasan)
                            </span>
                            <span>•</span>
                            <span><strong>{{ product.sold_count }}</strong> unit terjual</span>
                            <span>•</span>
                            <span>Berat {{ formatWeight(product.weight_grams) }}</span>
                        </div>

                        <!-- Price Box -->
                        <div v-if="selectedVariant" class="mt-6 rounded-2xl bg-slate-50 p-4 dark:bg-slate-950">
                            <div class="flex flex-wrap items-baseline gap-3">
                                <span class="text-3xl font-extrabold text-slate-900 dark:text-white">
                                    {{ formatIDR(selectedVariant.price) }}
                                </span>
                                <span
                                    v-if="selectedVariant.is_flash_sale && selectedVariant.regular_price > selectedVariant.price"
                                    class="text-base text-slate-400 line-through"
                                >
                                    {{ formatIDR(selectedVariant.regular_price) }}
                                </span>
                                <span
                                    v-else-if="selectedVariant.compare_at_price && selectedVariant.compare_at_price > selectedVariant.price"
                                    class="text-base text-slate-400 line-through"
                                >
                                    {{ formatIDR(selectedVariant.compare_at_price) }}
                                </span>
                            </div>
                            <p class="mt-1.5 flex items-center gap-1.5 text-xs text-indigo-600 dark:text-indigo-400">
                                <CreditCard class="size-3.5" />
                                Cicilan 0% mulai <strong>{{ formatIDR(Math.ceil(selectedVariant.price / 12)) }}/bln</strong> × 12 bulan
                            </p>
                        </div>

                        <!-- Variant Selector -->
                        <div class="mt-6">
                            <label class="text-xs font-bold tracking-wider text-slate-500 uppercase">Pilih Varian / Konfigurasi</label>
                            <div class="mt-2.5 grid gap-2.5 sm:grid-cols-2">
                                <button
                                    v-for="v in product.variants"
                                    :key="v.id"
                                    type="button"
                                    :class="[
                                        'flex flex-col rounded-xl border p-3 text-left transition',
                                        selectedVariantId === v.id
                                            ? 'border-indigo-600 bg-indigo-50/70 ring-2 ring-indigo-600/20 dark:border-indigo-500 dark:bg-indigo-950/40'
                                            : 'border-slate-200 hover:border-slate-300 dark:border-slate-700 dark:hover:border-slate-600',
                                    ]"
                                    @click="
                                        selectedVariantId = v.id;
                                        quantity = 1;
                                    "
                                >
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-xs font-bold text-slate-900 dark:text-white">{{ v.name }}</span>
                                        <span
                                            :class="[
                                                'text-[11px] font-semibold',
                                                v.available_stock > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-500',
                                            ]"
                                        >
                                            {{ v.available_stock > 0 ? `Stok ${v.available_stock}` : 'Habis' }}
                                        </span>
                                    </div>
                                    <span class="mt-1 text-xs font-semibold text-indigo-600 dark:text-indigo-400">{{ formatIDR(v.price) }}</span>
                                </button>
                            </div>
                        </div>

                        <!-- Quantity & Actions -->
                        <div class="mt-6 flex flex-wrap items-center gap-3">
                            <div class="flex items-center rounded-xl border border-slate-200 dark:border-slate-700">
                                <button
                                    type="button"
                                    class="p-2.5 text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                                    aria-label="Kurangi jumlah"
                                    @click="quantity = Math.max(1, quantity - 1)"
                                >
                                    <Minus class="size-4" />
                                </button>
                                <span class="w-10 text-center text-sm font-bold">{{ quantity }}</span>
                                <button
                                    type="button"
                                    class="p-2.5 text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                                    aria-label="Tambah jumlah"
                                    @click="quantity = Math.min(selectedVariant?.available_stock ?? 1, quantity + 1)"
                                >
                                    <Plus class="size-4" />
                                </button>
                            </div>

                            <button
                                type="button"
                                :disabled="!selectedVariant || selectedVariant.available_stock <= 0"
                                class="flex flex-1 items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-md shadow-indigo-600/25 transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:bg-slate-300"
                                @click="addToCart(false)"
                            >
                                <ShoppingCart class="size-4" />
                                Tambah ke Keranjang
                            </button>

                            <button
                                type="button"
                                :disabled="!selectedVariant || selectedVariant.available_stock <= 0"
                                class="rounded-xl border border-indigo-600 px-5 py-3 text-sm font-semibold text-indigo-600 transition hover:bg-indigo-50 disabled:opacity-40 dark:text-indigo-400 dark:hover:bg-indigo-950/40"
                                @click="addToCart(true)"
                            >
                                Beli Langsung
                            </button>
                        </div>

                        <div class="mt-4 flex flex-wrap gap-3 border-t border-slate-100 pt-4 text-xs dark:border-slate-800">
                            <button
                                type="button"
                                class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                                @click="toggleWishlist"
                            >
                                <Heart class="size-4" :class="{ 'fill-rose-500 text-rose-500': isWishlisted }" />
                                {{ isWishlisted ? 'Tersimpan di Wishlist' : 'Simpan ke Wishlist' }}
                            </button>
                            <button
                                type="button"
                                class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                                @click="toggleCompare"
                            >
                                <GitCompareArrows class="size-4" :class="{ 'text-indigo-600': isCompared }" />
                                {{ isCompared ? 'Ada di Perbandingan' : 'Bandingkan Spesifikasi' }}
                            </button>
                            <span class="ml-auto inline-flex items-center gap-1.5 text-slate-500">
                                <Truck class="size-4" />
                                Siap kirim dengan Asuransi Elektronik
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabs: Specs / Reviews / Q&A -->
            <div class="mt-10 rounded-3xl border border-slate-200 bg-white p-6 sm:p-8 dark:border-slate-800 dark:bg-slate-900">
                <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-4 dark:border-slate-800">
                    <button
                        type="button"
                        :class="[
                            'rounded-xl px-4 py-2 text-sm font-semibold transition',
                            activeTab === 'specs' ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800',
                        ]"
                        @click="activeTab = 'specs'"
                    >
                        Deskripsi & Spesifikasi Teknis
                    </button>
                    <button
                        type="button"
                        :class="[
                            'inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-sm font-semibold transition',
                            activeTab === 'reviews' ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800',
                        ]"
                        @click="activeTab = 'reviews'"
                    >
                        <Star class="size-4" />
                        Ulasan Pembeli ({{ product.reviews.length }})
                    </button>
                    <button
                        type="button"
                        :class="[
                            'inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-sm font-semibold transition',
                            activeTab === 'qa' ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800',
                        ]"
                        @click="activeTab = 'qa'"
                    >
                        <MessageSquare class="size-4" />
                        Diskusi Q&A ({{ product.questions.length }})
                    </button>
                </div>

                <!-- Specs Tab -->
                <div v-if="activeTab === 'specs'" class="mt-6 grid gap-8 lg:grid-cols-12">
                    <div class="lg:col-span-5">
                        <h2 class="text-lg font-bold">Ringkasan Produk</h2>
                        <p class="mt-3 text-sm leading-relaxed whitespace-pre-line text-slate-600 dark:text-slate-300">
                            {{ product.description }}
                        </p>
                        <div class="mt-5 grid grid-cols-2 gap-3 rounded-2xl bg-slate-50 p-4 text-xs dark:bg-slate-950">
                            <div>
                                <span class="text-slate-400">Dimensi Paket</span>
                                <p class="font-semibold">{{ product.dimensions }}</p>
                            </div>
                            <div>
                                <span class="text-slate-400">Berat Pengiriman</span>
                                <p class="font-semibold">{{ formatWeight(product.weight_grams) }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-5 lg:col-span-7">
                        <h2 class="text-lg font-bold">Matriks Spesifikasi Teknis</h2>
                        <div
                            v-for="group in product.spec_groups"
                            :key="group.group"
                            class="overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800"
                        >
                            <div class="bg-slate-100 px-4 py-2.5 text-xs font-bold tracking-wider text-slate-700 uppercase dark:bg-slate-800 dark:text-slate-200">
                                {{ group.group }}
                            </div>
                            <dl class="divide-y divide-slate-100 dark:divide-slate-800">
                                <div v-for="spec in group.items" :key="spec.key" class="grid grid-cols-3 gap-4 px-4 py-3 text-sm">
                                    <dt class="font-medium text-slate-500 dark:text-slate-400">{{ spec.key }}</dt>
                                    <dd class="col-span-2 font-semibold text-slate-900 dark:text-slate-100">{{ spec.value }}</dd>
                                </div>
                            </dl>
                        </div>
                    </div>
                </div>

                <!-- Reviews Tab -->
                <div v-else-if="activeTab === 'reviews'" class="mt-6 space-y-6">
                    <form
                        v-if="canReview"
                        class="rounded-2xl border border-indigo-200 bg-indigo-50/50 p-5 dark:border-indigo-900 dark:bg-indigo-950/30"
                        @submit.prevent="submitReview"
                    >
                        <h3 class="text-sm font-bold">Tulis Ulasan Pembeli Terverifikasi</h3>
                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            <div>
                                <label class="text-xs font-semibold">Rating (1–5)</label>
                                <select v-model="reviewForm.rating" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-900">
                                    <option :value="5">5 Bintang — Sempurna</option>
                                    <option :value="4">4 Bintang — Sangat Bagus</option>
                                    <option :value="3">3 Bintang — Cukup</option>
                                    <option :value="2">2 Bintang — Kurang</option>
                                    <option :value="1">1 Bintang — Buruk</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-xs font-semibold">Judul Singkat</label>
                                <input v-model="reviewForm.title" type="text" required class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-900" />
                            </div>
                        </div>
                        <div class="mt-3">
                            <label class="text-xs font-semibold">Pengalaman Penggunaan</label>
                            <textarea v-model="reviewForm.comment" rows="3" required class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-900" />
                        </div>
                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            <input v-model="reviewForm.pros" type="text" placeholder="Kelebihan (pisahkan koma)" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-900" />
                            <input v-model="reviewForm.cons" type="text" placeholder="Kekurangan (pisahkan koma)" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-900" />
                        </div>
                        <button type="submit" :disabled="reviewForm.processing" class="mt-3 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white">
                            Kirim Ulasan
                        </button>
                    </form>

                    <div v-for="rev in product.reviews" :key="rev.id" class="rounded-2xl border border-slate-200 p-5 dark:border-slate-800">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="text-sm font-bold">{{ rev.user_name }}</span>
                                <span v-if="rev.is_verified_purchase" class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
                                    <CheckCircle2 class="size-3" />
                                    Pembeli Terverifikasi
                                </span>
                            </div>
                            <span class="text-xs text-slate-400">{{ rev.created_at }}</span>
                        </div>
                        <div class="mt-1.5 flex items-center gap-1 text-amber-400">
                            <Star v-for="n in rev.rating" :key="n" class="size-4 fill-current" />
                        </div>
                        <h4 class="mt-2 text-sm font-bold">{{ rev.title }}</h4>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ rev.comment }}</p>
                        <div v-if="rev.pros.length > 0" class="mt-3 flex flex-wrap gap-1.5">
                            <span v-for="p in rev.pros" :key="p" class="rounded-md bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                                + {{ p }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Q&A Tab -->
                <div v-else class="mt-6 space-y-6">
                    <form
                        v-if="page.props.auth.user"
                        class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-slate-50 p-4 sm:flex-row dark:border-slate-800 dark:bg-slate-950"
                        @submit.prevent="submitQuestion"
                    >
                        <input
                            v-model="questionForm.question"
                            type="text"
                            required
                            placeholder="Tanyakan kompatibilitas, garansi, atau kelengkapan dalam box..."
                            class="flex-1 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-900"
                        />
                        <button type="submit" :disabled="questionForm.processing" class="rounded-xl bg-indigo-600 px-5 py-2.5 text-xs font-semibold text-white">
                            Kirim Pertanyaan
                        </button>
                    </form>

                    <div v-for="q in product.questions" :key="q.id" class="rounded-2xl border border-slate-200 p-5 dark:border-slate-800">
                        <div class="flex items-start gap-3">
                            <HelpCircle class="mt-0.5 size-4 shrink-0 text-indigo-500" />
                            <div class="flex-1">
                                <p class="text-sm font-semibold">{{ q.question }}</p>
                                <p class="mt-0.5 text-xs text-slate-400">Oleh {{ q.user_name }} • {{ q.created_at }}</p>
                                <div v-if="q.answer" class="mt-3 rounded-xl bg-slate-50 p-3.5 text-sm dark:bg-slate-950">
                                    <span class="text-xs font-bold text-indigo-600 dark:text-indigo-400">Jawaban {{ q.answered_by || 'Teknisi Voltara' }}</span>
                                    <p class="mt-1 text-slate-700 dark:text-slate-300">{{ q.answer }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Related Products -->
            <section v-if="relatedProducts.length > 0" class="mt-12">
                <h2 class="mb-5 text-xl font-bold">Produk Elektronik Terkait</h2>
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    <ProductCard v-for="rel in relatedProducts" :key="rel.id" :product="rel" />
                </div>
            </section>
        </div>
    </StorefrontLayout>
</template>
