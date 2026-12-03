<script setup lang="ts">
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Cpu,
    Headset,
    LayoutDashboard,
    LogOut,
    Moon,
    Package,
    ShoppingBag,
    Sun,
    Tags,
} from '@lucide/vue';
import type { SharedPageProps } from '@/types';
import { useTheme } from '@/composables/useTheme';

const page = usePage<SharedPageProps>();
const { resolvedTheme, toggleTheme } = useTheme();

const currentUrl = computed(() => page.url);

const navItems = [
    { label: 'Dashboard & Analitik', routeName: 'admin.dashboard', pathPrefix: '/admin', exact: true, icon: LayoutDashboard },
    { label: 'Produk & Inventori', routeName: 'admin.products.index', pathPrefix: '/admin/products', exact: false, icon: Package },
    { label: 'Pesanan & Serial No.', routeName: 'admin.orders.index', pathPrefix: '/admin/orders', exact: false, icon: ShoppingBag },
    { label: 'Promo, Kategori & Brand', routeName: 'admin.promotions.index', pathPrefix: '/admin/promotions', exact: false, icon: Tags },
    { label: 'Klaim RMA & Q&A', routeName: 'admin.support.index', pathPrefix: '/admin/support', exact: false, icon: Headset },
];

function isActive(item: (typeof navItems)[number]): boolean {
    if (item.exact) {
        return currentUrl.value === '/admin';
    }
    return currentUrl.value.startsWith(item.pathPrefix);
}

function logout(): void {
    router.post(route('logout'));
}
</script>

<template>
    <div class="flex min-h-dvh bg-slate-100 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
        <!-- Sidebar -->
        <aside class="hidden w-64 shrink-0 flex-col border-r border-slate-200 bg-white lg:flex dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center gap-2.5 border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                <div class="flex size-9 items-center justify-center rounded-xl bg-indigo-600 text-white">
                    <Cpu class="size-5" />
                </div>
                <div>
                    <span class="block text-sm font-bold">Voltara Admin</span>
                    <span class="block text-[11px] text-slate-500">Enterprise Operations</span>
                </div>
            </div>

            <nav aria-label="Menu Admin" class="flex-1 space-y-1 p-3">
                <Link
                    v-for="item in navItems"
                    :key="item.routeName"
                    :href="route(item.routeName)"
                    :class="[
                        'flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm font-medium transition',
                        isActive(item)
                            ? 'bg-indigo-600 text-white shadow-sm shadow-indigo-600/30'
                            : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800',
                    ]"
                >
                    <component :is="item.icon" class="size-4" />
                    <span>{{ item.label }}</span>
                </Link>
            </nav>

            <div class="space-y-2 border-t border-slate-200 p-4 dark:border-slate-800">
                <Link
                    :href="route('home')"
                    class="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                >
                    <ArrowLeft class="size-4" />
                    Kembali ke Storefront
                </Link>
                <button
                    type="button"
                    class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-xs font-semibold text-rose-600 transition hover:bg-rose-50 dark:hover:bg-rose-950/40"
                    @click="logout"
                >
                    <LogOut class="size-4" />
                    Keluar
                </button>
            </div>
        </aside>

        <!-- Main Area -->
        <div class="flex flex-1 flex-col overflow-x-hidden">
            <header class="flex items-center justify-between border-b border-slate-200 bg-white px-4 py-3 sm:px-6 dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center gap-2 overflow-x-auto lg:hidden">
                    <Link
                        v-for="item in navItems"
                        :key="item.routeName"
                        :href="route(item.routeName)"
                        :class="[
                            'shrink-0 rounded-lg px-2.5 py-1.5 text-xs font-semibold',
                            isActive(item) ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200',
                        ]"
                    >
                        {{ item.label }}
                    </Link>
                </div>
                <div class="hidden text-sm font-medium text-slate-500 lg:block">
                    Masuk sebagai <strong class="text-slate-900 dark:text-white">{{ page.props.auth.user?.name }}</strong>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        class="rounded-xl p-2 text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                        aria-label="Ubah tema"
                        @click="toggleTheme"
                    >
                        <Sun v-if="resolvedTheme === 'dark'" class="size-4 text-amber-400" />
                        <Moon v-else class="size-4" />
                    </button>
                    <Link
                        :href="route('home')"
                        class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-semibold hover:bg-slate-50 lg:hidden dark:border-slate-700"
                    >
                        Toko
                    </Link>
                </div>
            </header>

            <div v-if="page.props.flash.success || page.props.flash.error || page.props.flash.info" class="px-4 pt-4 sm:px-6">
                <div
                    v-if="page.props.flash.success"
                    class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-200"
                >
                    {{ page.props.flash.success }}
                </div>
                <div
                    v-else-if="page.props.flash.error"
                    class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800 dark:border-rose-900 dark:bg-rose-950/60 dark:text-rose-200"
                >
                    {{ page.props.flash.error }}
                </div>
                <div
                    v-else-if="page.props.flash.info"
                    class="rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-3 text-sm font-medium text-indigo-800 dark:border-indigo-900 dark:bg-indigo-950/60 dark:text-indigo-200"
                >
                    {{ page.props.flash.info }}
                </div>
            </div>

            <main class="flex-1 p-4 sm:p-6">
                <slot />
            </main>
        </div>
    </div>
</template>
