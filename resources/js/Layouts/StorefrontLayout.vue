<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    CheckCircle2,
    Cpu,
    GitCompareArrows,
    Heart,
    Info,
    LayoutDashboard,
    LogOut,
    Menu,
    Moon,
    Package,
    Search,
    ShieldCheck,
    ShoppingCart,
    Sun,
    User,
    X,
    XCircle,
} from '@lucide/vue';
import type { SharedPageProps } from '@/types';
import { useTheme } from '@/composables/useTheme';
import { formatIDR } from '@/utils/format';

const page = usePage<SharedPageProps>();
const { resolvedTheme, toggleTheme } = useTheme();

const searchQuery = ref('');
const mobileMenuOpen = ref(false);
const dismissedFlash = ref(false);

const user = computed(() => page.props.auth.user);
const cartCount = computed(() => page.props.cartSummary.count);
const compareCount = computed(() => page.props.compareIds.length);
const wishlistCount = computed(() => page.props.wishlistIds.length);

const activeFlash = computed(() => {
    if (dismissedFlash.value) {
        return null;
    }
    if (page.props.flash.success) {
        return { type: 'success', text: page.props.flash.success };
    }
    if (page.props.flash.error) {
        return { type: 'error', text: page.props.flash.error };
    }
    if (page.props.flash.info) {
        return { type: 'info', text: page.props.flash.info };
    }
    return null;
});

watch(
    () => [page.props.flash.success, page.props.flash.error, page.props.flash.info],
    () => {
        dismissedFlash.value = false;
    },
);

function submitSearch(): void {
    router.get(route('catalog.index'), { q: searchQuery.value || undefined });
    mobileMenuOpen.value = false;
}

function logout(): void {
    router.post(route('logout'));
}
</script>

<template>
    <div class="flex min-h-dvh flex-col bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
        <!-- Top Warranty & Promo Bar -->
        <div class="border-b border-indigo-500/20 bg-slate-900 px-4 py-2 text-xs text-slate-200 dark:bg-slate-950">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2">
                <p class="flex items-center gap-1.5 font-medium">
                    <ShieldCheck class="size-4 text-emerald-400" />
                    <span>100% Produk Elektronik Garansi Resmi Indonesia • Cicilan 0% hingga 12 Bulan</span>
                </p>
                <div class="flex items-center gap-4 text-slate-300">
                    <span>Voucher: <strong class="font-mono text-indigo-300">VOLTARA10</strong></span>
                    <Link :href="route('rma.index')" class="hidden hover:text-white sm:inline">Pusat Klaim Garansi (RMA)</Link>
                </div>
            </div>
        </div>

        <!-- Main Sticky Header -->
        <header class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/90 backdrop-blur-md dark:border-slate-800 dark:bg-slate-900/90">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden dark:text-slate-300 dark:hover:bg-slate-800"
                        aria-label="Buka menu navigasi"
                        @click="mobileMenuOpen = !mobileMenuOpen"
                    >
                        <Menu v-if="!mobileMenuOpen" class="size-5" />
                        <X v-else class="size-5" />
                    </button>

                    <Link :href="route('home')" class="flex items-center gap-2.5">
                        <div class="flex size-9 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-md shadow-indigo-600/30">
                            <Cpu class="size-5" />
                        </div>
                        <div class="leading-tight">
                            <span class="block text-base font-bold tracking-tight text-slate-900 dark:text-white">Voltara</span>
                            <span class="block text-[10px] font-semibold tracking-widest text-indigo-600 uppercase dark:text-indigo-400">
                                Electronics
                            </span>
                        </div>
                    </Link>
                </div>

                <!-- Search Bar -->
                <form class="hidden max-w-xl flex-1 md:block" @submit.prevent="submitSearch">
                    <div class="relative">
                        <Search class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" />
                        <input
                            v-model="searchQuery"
                            type="search"
                            placeholder="Cari laptop M4, RTX 4070, monitor OLED, headphone ANC..."
                            class="w-full rounded-xl border border-slate-200 bg-slate-100/80 py-2 pr-20 pl-10 text-sm text-slate-900 placeholder-slate-400 transition focus:border-indigo-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:focus:bg-slate-900"
                        />
                        <button
                            type="submit"
                            class="absolute top-1/2 right-1.5 -translate-y-1/2 rounded-lg bg-indigo-600 px-3 py-1 text-xs font-semibold text-white transition hover:bg-indigo-700"
                        >
                            Cari
                        </button>
                    </div>
                </form>

                <!-- Action Icons -->
                <div class="flex items-center gap-1.5 sm:gap-2">
                    <button
                        type="button"
                        class="rounded-xl p-2 text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                        :aria-label="resolvedTheme === 'dark' ? 'Aktifkan mode terang' : 'Aktifkan mode gelap'"
                        @click="toggleTheme"
                    >
                        <Sun v-if="resolvedTheme === 'dark'" class="size-5 text-amber-400" />
                        <Moon v-else class="size-5" />
                    </button>

                    <Link
                        :href="route('compare.index')"
                        class="relative rounded-xl p-2 text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                        title="Bandingkan Spesifikasi"
                    >
                        <GitCompareArrows class="size-5" />
                        <span
                            v-if="compareCount > 0"
                            class="absolute -top-0.5 -right-0.5 flex size-4 items-center justify-center rounded-full bg-indigo-600 text-[10px] font-bold text-white"
                        >
                            {{ compareCount }}
                        </span>
                    </Link>

                    <Link
                        v-if="user"
                        :href="route('wishlist.index')"
                        class="relative rounded-xl p-2 text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                        title="Wishlist"
                    >
                        <Heart class="size-5" />
                        <span
                            v-if="wishlistCount > 0"
                            class="absolute -top-0.5 -right-0.5 flex size-4 items-center justify-center rounded-full bg-rose-500 text-[10px] font-bold text-white"
                        >
                            {{ wishlistCount }}
                        </span>
                    </Link>

                    <Link
                        :href="route('cart.index')"
                        class="relative flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-sm font-semibold text-slate-800 transition hover:border-indigo-400 hover:bg-indigo-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:hover:border-indigo-500"
                    >
                        <ShoppingCart class="size-4 text-indigo-600 dark:text-indigo-400" />
                        <span class="hidden sm:inline">Keranjang</span>
                        <span
                            v-if="cartCount > 0"
                            class="rounded-full bg-indigo-600 px-1.5 py-0.5 text-[11px] font-bold text-white"
                        >
                            {{ cartCount }}
                        </span>
                    </Link>

                    <template v-if="user">
                        <Link
                            v-if="user.is_staff_or_admin"
                            :href="route('admin.dashboard')"
                            class="hidden items-center gap-1.5 rounded-xl bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-slate-800 sm:inline-flex dark:bg-indigo-600 dark:hover:bg-indigo-700"
                        >
                            <LayoutDashboard class="size-3.5" />
                            Admin
                        </Link>
                        <Link
                            :href="route('orders.index')"
                            class="hidden rounded-xl p-2 text-slate-600 transition hover:bg-slate-100 sm:inline-flex dark:text-slate-300 dark:hover:bg-slate-800"
                            title="Pesanan Saya"
                        >
                            <Package class="size-5" />
                        </Link>
                        <Link
                            :href="route('account.index')"
                            class="inline-flex items-center gap-1.5 rounded-xl px-2.5 py-1.5 text-sm font-medium text-slate-700 transition hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800"
                        >
                            <User class="size-4" />
                            <span class="hidden max-w-24 truncate lg:inline">{{ user.name.split(' ')[0] }}</span>
                        </Link>
                        <button
                            type="button"
                            class="hidden rounded-xl p-2 text-slate-500 transition hover:bg-rose-50 hover:text-rose-600 sm:inline-flex dark:hover:bg-rose-950/50"
                            title="Keluar"
                            @click="logout"
                        >
                            <LogOut class="size-4" />
                        </button>
                    </template>
                    <template v-else>
                        <Link
                            :href="route('login')"
                            class="rounded-xl bg-indigo-600 px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-indigo-700 sm:text-sm"
                        >
                            Masuk
                        </Link>
                    </template>
                </div>
            </div>

            <!-- Category Strip -->
            <nav aria-label="Kategori Elektronik" class="hidden border-t border-slate-100 bg-slate-50/70 lg:block dark:border-slate-800/80 dark:bg-slate-900/60">
                <div class="mx-auto flex max-w-7xl items-center gap-1 overflow-x-auto px-6 py-2 text-xs font-medium text-slate-600 dark:text-slate-300">
                    <Link
                        :href="route('catalog.index')"
                        class="shrink-0 rounded-lg px-2.5 py-1 transition hover:bg-white hover:text-indigo-600 dark:hover:bg-slate-800 dark:hover:text-indigo-400"
                    >
                        Semua Produk
                    </Link>
                    <Link
                        v-for="cat in page.props.navCategories"
                        :key="cat.id"
                        :href="route('catalog.index', { category: cat.slug })"
                        class="shrink-0 rounded-lg px-2.5 py-1 transition hover:bg-white hover:text-indigo-600 dark:hover:bg-slate-800 dark:hover:text-indigo-400"
                    >
                        {{ cat.name }}
                    </Link>
                </div>
            </nav>

            <!-- Mobile Menu Drawer -->
            <div v-if="mobileMenuOpen" class="border-t border-slate-200 bg-white px-4 py-4 lg:hidden dark:border-slate-800 dark:bg-slate-900">
                <form class="mb-3" @submit.prevent="submitSearch">
                    <div class="flex gap-2">
                        <input
                            v-model="searchQuery"
                            type="search"
                            placeholder="Cari perangkat elektronik..."
                            class="flex-1 rounded-xl border border-slate-200 bg-slate-100 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800"
                        />
                        <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white">Cari</button>
                    </div>
                </form>
                <div class="grid grid-cols-2 gap-1.5 text-sm">
                    <Link :href="route('catalog.index')" class="rounded-lg px-3 py-2 font-medium hover:bg-slate-100 dark:hover:bg-slate-800" @click="mobileMenuOpen = false">
                        Semua Produk
                    </Link>
                    <Link
                        v-for="cat in page.props.navCategories"
                        :key="cat.id"
                        :href="route('catalog.index', { category: cat.slug })"
                        class="rounded-lg px-3 py-2 hover:bg-slate-100 dark:hover:bg-slate-800"
                        @click="mobileMenuOpen = false"
                    >
                        {{ cat.name }}
                    </Link>
                    <template v-if="user">
                        <Link :href="route('orders.index')" class="rounded-lg px-3 py-2 font-medium hover:bg-slate-100 dark:hover:bg-slate-800" @click="mobileMenuOpen = false">
                            Pesanan Saya
                        </Link>
                        <Link :href="route('rma.index')" class="rounded-lg px-3 py-2 font-medium hover:bg-slate-100 dark:hover:bg-slate-800" @click="mobileMenuOpen = false">
                            Klaim Garansi (RMA)
                        </Link>
                        <Link v-if="user.is_staff_or_admin" :href="route('admin.dashboard')" class="rounded-lg bg-indigo-600 px-3 py-2 font-semibold text-white" @click="mobileMenuOpen = false">
                            Dashboard Admin
                        </Link>
                        <button type="button" class="rounded-lg px-3 py-2 text-left text-rose-600 hover:bg-rose-50" @click="logout">
                            Keluar
                        </button>
                    </template>
                </div>
            </div>
        </header>

        <!-- Flash Notification -->
        <div v-if="activeFlash" class="mx-auto mt-4 w-full max-w-7xl px-4 sm:px-6">
            <div
                role="status"
                :class="[
                    'flex items-center justify-between gap-3 rounded-xl border px-4 py-3 text-sm font-medium shadow-sm',
                    activeFlash.type === 'success'
                        ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-200'
                        : activeFlash.type === 'error'
                          ? 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-900 dark:bg-rose-950/60 dark:text-rose-200'
                          : 'border-indigo-200 bg-indigo-50 text-indigo-800 dark:border-indigo-900 dark:bg-indigo-950/60 dark:text-indigo-200',
                ]"
            >
                <div class="flex items-center gap-2.5">
                    <CheckCircle2 v-if="activeFlash.type === 'success'" class="size-4 shrink-0" />
                    <XCircle v-else-if="activeFlash.type === 'error'" class="size-4 shrink-0" />
                    <Info v-else class="size-4 shrink-0" />
                    <span>{{ activeFlash.text }}</span>
                </div>
                <button type="button" aria-label="Tutup notifikasi" class="rounded p-1 hover:bg-black/5" @click="dismissedFlash = true">
                    <X class="size-4" />
                </button>
            </div>
        </div>

        <!-- Page Content -->
        <main class="flex-1">
            <slot />
        </main>

        <!-- Footer -->
        <footer class="mt-16 border-t border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
            <div class="mx-auto grid max-w-7xl gap-8 px-4 py-12 sm:px-6 md:grid-cols-4">
                <div>
                    <div class="flex items-center gap-2">
                        <div class="flex size-8 items-center justify-center rounded-lg bg-indigo-600 text-white">
                            <Cpu class="size-4" />
                        </div>
                        <span class="text-base font-bold">Voltara Electronics</span>
                    </div>
                    <p class="mt-3 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                        Destinasi resmi perangkat elektronik flagship, laptop kreator, komponen PC, dan ekosistem gaming bergaransi resmi distributor Indonesia.
                    </p>
                </div>
                <div>
                    <h2 class="text-xs font-semibold tracking-wider text-slate-900 uppercase dark:text-white">Belanja</h2>
                    <ul class="mt-3 space-y-2 text-xs text-slate-500 dark:text-slate-400">
                        <li><Link :href="route('catalog.index')" class="hover:text-indigo-600">Semua Katalog</Link></li>
                        <li><Link :href="route('catalog.index', { flash_sale: 1 })" class="hover:text-indigo-600">Tech Flash Deal</Link></li>
                        <li><Link :href="route('compare.index')" class="hover:text-indigo-600">Bandingkan Spesifikasi</Link></li>
                        <li><Link :href="route('cart.index')" class="hover:text-indigo-600">Keranjang ({{ formatIDR(page.props.cartSummary.subtotal) }})</Link></li>
                    </ul>
                </div>
                <div>
                    <h2 class="text-xs font-semibold tracking-wider text-slate-900 uppercase dark:text-white">Layanan Pelanggan</h2>
                    <ul class="mt-3 space-y-2 text-xs text-slate-500 dark:text-slate-400">
                        <li><Link :href="route('orders.index')" class="hover:text-indigo-600">Lacak Pesanan & Invoice</Link></li>
                        <li><Link :href="route('rma.index')" class="hover:text-indigo-600">Pusat Klaim Garansi & RMA</Link></li>
                        <li><Link :href="route('account.index')" class="hover:text-indigo-600">Alamat & Poin Loyalitas</Link></li>
                    </ul>
                </div>
                <div>
                    <h2 class="text-xs font-semibold tracking-wider text-slate-900 uppercase dark:text-white">Pembayaran & Pengiriman</h2>
                    <p class="mt-3 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                        Mendukung BCA/Mandiri/BNI Virtual Account, QRIS, GoPay, OVO, Cicilan 0% Kartu Kredit, serta kurir JNE, J&T, SiCepat, & Instant Courier ber-asuransi.
                    </p>
                </div>
            </div>
            <div class="border-t border-slate-100 py-4 text-center text-xs text-slate-400 dark:border-slate-800">
                © {{ new Date().getFullYear() }} Voltara Electronics Indonesia. Dibangun dengan Laravel 13, Inertia.js, Vue 3 & PostgreSQL.
            </div>
        </footer>
    </div>
</template>
