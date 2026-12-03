<script setup lang="ts">
import { reactive, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Plus, Search } from '@lucide/vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import type { Paginated } from '@/types';
import { formatIDR } from '@/utils/format';

interface VariantRow {
    id: number;
    sku: string;
    name: string;
    price: number;
    cost_price: number;
    stock: number;
    reserved_stock: number;
    low_stock_threshold: number;
}

interface ProductRow {
    id: number;
    name: string;
    slug: string;
    sku_prefix: string;
    category_name: string;
    brand_name: string;
    image_url: string;
    is_active: boolean;
    sold_count: number;
    total_stock: number;
    variants: VariantRow[];
}

const props = defineProps<{
    products: Paginated<ProductRow>;
    categories: Array<{ id: number; name: string }>;
    brands: Array<{ id: number; name: string }>;
    search: string;
}>();

const searchInput = ref(props.search);
const showCreateModal = ref(false);
const stockForms = reactive<Record<number, { delta: number; price: number }>>({});

for (const p of props.products.data) {
    for (const v of p.variants) {
        stockForms[v.id] = { delta: 5, price: v.price };
    }
}

const createForm = useForm({
    name: '',
    category_id: props.categories[0]?.id ?? 1,
    brand_id: props.brands[0]?.id ?? 1,
    sku_prefix: '',
    short_description: '',
    description: '',
    warranty_months: 12,
    warranty_type: 'Garansi Resmi Indonesia',
    weight_grams: 1200,
    image_url: '/images/products/laptop.svg',
    is_featured: true,
    variant_name: 'Standard Edition',
    variant_sku: '',
    price: 5000000,
    compare_at_price: null as number | null,
    cost_price: 4000000,
    stock: 10,
    spec_key: 'Prosesor',
    spec_value: '',
});

function runSearch(): void {
    router.get(route('admin.products.index'), { q: searchInput.value || undefined });
}

function adjustVariant(variantId: number): void {
    const f = stockForms[variantId];
    if (!f) {
        return;
    }
    router.patch(route('admin.variants.stock', { variant: variantId }), {
        delta: f.delta,
        price: f.price,
    }, { preserveScroll: true });
}

function toggleProduct(productId: number): void {
    router.patch(route('admin.products.toggle', { product: productId }), {}, { preserveScroll: true });
}

function submitProduct(): void {
    createForm.post(route('admin.products.store'), {
        onSuccess: () => {
            showCreateModal.value = false;
            createForm.reset();
        },
    });
}
</script>

<template>
    <AdminLayout>
        <Head title="Kelola Produk & Inventori" />

        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold">Manajemen Produk, Varian & Stok</h1>
                    <p class="text-sm text-slate-500">Setiap penyesuaian stok tercatat di Stock Movement Ledger.</p>
                </div>
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-semibold text-white"
                    @click="showCreateModal = true"
                >
                    <Plus class="size-4" />
                    Tambah Produk Elektronik
                </button>
            </div>

            <form class="flex max-w-md gap-2" @submit.prevent="runSearch">
                <div class="relative flex-1">
                    <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                    <input
                        v-model="searchInput"
                        type="search"
                        placeholder="Cari nama produk atau SKU..."
                        class="w-full rounded-xl border border-slate-200 bg-white py-2 pr-3 pl-9 text-sm dark:border-slate-700 dark:bg-slate-900"
                    />
                </div>
                <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white dark:bg-indigo-600">Cari</button>
            </form>

            <div class="space-y-4">
                <div
                    v-for="p in products.data"
                    :key="p.id"
                    class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
                >
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4 dark:border-slate-800">
                        <div class="flex items-center gap-3">
                            <img :src="p.image_url" :alt="p.name" class="size-12 rounded-xl object-cover" />
                            <div>
                                <h2 class="text-sm font-bold">{{ p.name }}</h2>
                                <p class="text-xs text-slate-500">{{ p.brand_name }} • {{ p.category_name }} • Terjual {{ p.sold_count }}</p>
                            </div>
                        </div>
                        <button
                            type="button"
                            :class="[
                                'rounded-xl px-3 py-1.5 text-xs font-bold',
                                p.is_active ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-slate-200 text-slate-600',
                            ]"
                            @click="toggleProduct(p.id)"
                        >
                            {{ p.is_active ? 'Aktif di Toko' : 'Nonaktif' }}
                        </button>
                    </div>

                    <div class="mt-4 space-y-2.5">
                        <div
                            v-for="v in p.variants"
                            :key="v.id"
                            class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-slate-50 p-3 text-xs dark:bg-slate-950"
                        >
                            <div>
                                <p class="font-bold">{{ v.name }}</p>
                                <p class="font-mono text-[11px] text-slate-500">
                                    SKU: {{ v.sku }} • Stok: <strong>{{ v.stock }}</strong> (Reservasi: {{ v.reserved_stock }}) • HPP: {{ formatIDR(v.cost_price) }}
                                </p>
                            </div>
                            <div v-if="stockForms[v.id]" class="flex flex-wrap items-center gap-2">
                                <label class="text-[11px] text-slate-500">Harga:</label>
                                <input v-model.number="stockForms[v.id].price" type="number" class="w-28 rounded-lg border border-slate-200 bg-white px-2 py-1 text-xs dark:border-slate-700 dark:bg-slate-900" />
                                <label class="text-[11px] text-slate-500">+/- Stok:</label>
                                <input v-model.number="stockForms[v.id].delta" type="number" class="w-16 rounded-lg border border-slate-200 bg-white px-2 py-1 text-xs dark:border-slate-700 dark:bg-slate-900" />
                                <button
                                    type="button"
                                    class="rounded-lg bg-indigo-600 px-3 py-1.5 font-semibold text-white"
                                    @click="adjustVariant(v.id)"
                                >
                                    Simpan
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <ModalDialog :open="showCreateModal" title="Tambah Produk Elektronik Baru" max-width-class="max-w-2xl" @close="showCreateModal = false">
            <form class="space-y-3" @submit.prevent="submitProduct">
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="text-xs font-semibold">Nama Produk</label>
                        <input v-model="createForm.name" type="text" required class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800" />
                    </div>
                    <div>
                        <label class="text-xs font-semibold">SKU Prefix</label>
                        <input v-model="createForm.sku_prefix" type="text" required placeholder="SNY-A7C2" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800" />
                    </div>
                </div>
                <div class="grid gap-3 sm:grid-cols-3">
                    <div>
                        <label class="text-xs font-semibold">Kategori</label>
                        <select v-model="createForm.category_id" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800">
                            <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-xs font-semibold">Merek</label>
                        <select v-model="createForm.brand_id" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800">
                            <option v-for="b in brands" :key="b.id" :value="b.id">{{ b.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-xs font-semibold">Ilustrasi</label>
                        <select v-model="createForm.image_url" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800">
                            <option value="/images/products/laptop.svg">Laptop</option>
                            <option value="/images/products/smartphone.svg">Smartphone</option>
                            <option value="/images/products/headphones.svg">Headphone</option>
                            <option value="/images/products/monitor.svg">Monitor</option>
                            <option value="/images/products/gpu.svg">GPU / PC</option>
                            <option value="/images/products/keyboard.svg">Keyboard</option>
                            <option value="/images/products/camera.svg">Kamera</option>
                            <option value="/images/products/powerbank.svg">Powerbank</option>
                        </select>
                    </div>
                </div>
                <input v-model="createForm.short_description" type="text" required placeholder="Ringkasan fitur utama (1 kalimat)" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800" />
                <textarea v-model="createForm.description" rows="2" required placeholder="Deskripsi lengkap produk" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800" />
                <div class="grid gap-3 sm:grid-cols-2">
                    <input v-model="createForm.variant_name" type="text" required placeholder="Nama Varian" class="rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800" />
                    <input v-model="createForm.variant_sku" type="text" required placeholder="SKU Varian Unik" class="rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800" />
                </div>
                <div class="grid gap-3 sm:grid-cols-4">
                    <div>
                        <label class="text-[11px] font-semibold">Harga Jual</label>
                        <input v-model.number="createForm.price" type="number" required class="mt-1 w-full rounded-xl border border-slate-200 px-2.5 py-1.5 text-sm dark:border-slate-700 dark:bg-slate-800" />
                    </div>
                    <div>
                        <label class="text-[11px] font-semibold">HPP (Modal)</label>
                        <input v-model.number="createForm.cost_price" type="number" required class="mt-1 w-full rounded-xl border border-slate-200 px-2.5 py-1.5 text-sm dark:border-slate-700 dark:bg-slate-800" />
                    </div>
                    <div>
                        <label class="text-[11px] font-semibold">Stok Awal</label>
                        <input v-model.number="createForm.stock" type="number" required class="mt-1 w-full rounded-xl border border-slate-200 px-2.5 py-1.5 text-sm dark:border-slate-700 dark:bg-slate-800" />
                    </div>
                    <div>
                        <label class="text-[11px] font-semibold">Garansi (Bln)</label>
                        <input v-model.number="createForm.warranty_months" type="number" required class="mt-1 w-full rounded-xl border border-slate-200 px-2.5 py-1.5 text-sm dark:border-slate-700 dark:bg-slate-800" />
                    </div>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <input v-model="createForm.spec_key" type="text" placeholder="Label Spek Utama (mis. Sensor)" class="rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800" />
                    <input v-model="createForm.spec_value" type="text" placeholder="Nilai Spek Utama" class="rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800" />
                </div>
                <button type="submit" :disabled="createForm.processing" class="w-full rounded-xl bg-indigo-600 py-2.5 text-sm font-semibold text-white">
                    Publikasikan Produk
                </button>
            </form>
        </ModalDialog>
    </AdminLayout>
</template>
