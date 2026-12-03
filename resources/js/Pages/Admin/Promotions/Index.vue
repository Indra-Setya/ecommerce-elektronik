<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { formatIDR } from '@/utils/format';

defineProps<{
    vouchers: Array<{
        id: number;
        code: string;
        name: string;
        discount_type: string;
        discount_value: number;
        min_purchase_amount: number;
        usage_count: number;
        is_active: boolean;
    }>;
    flashSales: Array<{
        id: number;
        title: string;
        ends_at: string;
        items: Array<{ id: number; flash_price: number; quota: number; sold_count: number; variant: { sku: string; product: { name: string } } }>;
    }>;
    categories: Array<{ id: number; name: string; slug: string; icon: string }>;
    brands: Array<{ id: number; name: string; country: string | null }>;
}>();

const voucherForm = useForm({
    code: '',
    name: '',
    description: '',
    discount_type: 'percentage',
    discount_value: 10,
    max_discount_amount: 500000,
    min_purchase_amount: 1000000,
    usage_limit: 100,
    days_valid: 30,
});

const categoryForm = useForm({
    name: '',
    icon: 'cpu',
    description: '',
});

const brandForm = useForm({
    name: '',
    country: '',
    warranty_support_info: '',
});

function createVoucher(): void {
    voucherForm.post(route('admin.vouchers.store'), { onSuccess: () => voucherForm.reset('code', 'name', 'description') });
}

function toggleVoucher(id: number): void {
    router.patch(route('admin.vouchers.toggle', { voucher: id }), {}, { preserveScroll: true });
}

function createCategory(): void {
    categoryForm.post(route('admin.categories.store'), { onSuccess: () => categoryForm.reset('name', 'description') });
}

function createBrand(): void {
    brandForm.post(route('admin.brands.store'), { onSuccess: () => brandForm.reset() });
}
</script>

<template>
    <AdminLayout>
        <Head title="Promo, Kategori & Merek" />

        <div class="space-y-8">
            <h1 class="text-2xl font-bold">Manajemen Voucher, Flash Sale, Kategori & Merek</h1>

            <div class="grid gap-6 lg:grid-cols-12">
                <!-- Create Voucher -->
                <section class="rounded-2xl border border-slate-200 bg-white p-6 lg:col-span-5 dark:border-slate-800 dark:bg-slate-900">
                    <h2 class="text-base font-bold">Terbitkan Voucher Baru</h2>
                    <form class="mt-4 space-y-3 text-xs" @submit.prevent="createVoucher">
                        <div class="grid gap-2 sm:grid-cols-2">
                            <input v-model="voucherForm.code" type="text" required placeholder="KODE (cth: TECH20)" class="rounded-xl border border-slate-200 px-3 py-2 font-mono uppercase dark:border-slate-700 dark:bg-slate-800" />
                            <input v-model="voucherForm.name" type="text" required placeholder="Nama Promo" class="rounded-xl border border-slate-200 px-3 py-2 dark:border-slate-700 dark:bg-slate-800" />
                        </div>
                        <div class="grid gap-2 sm:grid-cols-2">
                            <select v-model="voucherForm.discount_type" class="rounded-xl border border-slate-200 px-3 py-2 dark:border-slate-700 dark:bg-slate-800">
                                <option value="percentage">Persentase (%)</option>
                                <option value="fixed">Potongan Tetap (Rp)</option>
                                <option value="free_shipping">Subsidi Ongkir (Rp)</option>
                            </select>
                            <input v-model.number="voucherForm.discount_value" type="number" required placeholder="Nilai Diskon" class="rounded-xl border border-slate-200 px-3 py-2 dark:border-slate-700 dark:bg-slate-800" />
                        </div>
                        <div class="grid gap-2 sm:grid-cols-2">
                            <input v-model.number="voucherForm.min_purchase_amount" type="number" required placeholder="Min. Belanja" class="rounded-xl border border-slate-200 px-3 py-2 dark:border-slate-700 dark:bg-slate-800" />
                            <input v-model.number="voucherForm.days_valid" type="number" required placeholder="Masa Berlaku (Hari)" class="rounded-xl border border-slate-200 px-3 py-2 dark:border-slate-700 dark:bg-slate-800" />
                        </div>
                        <button type="submit" :disabled="voucherForm.processing" class="w-full rounded-xl bg-indigo-600 py-2.5 font-semibold text-white">
                            Buat Voucher
                        </button>
                    </form>
                </section>

                <!-- Voucher List -->
                <section class="rounded-2xl border border-slate-200 bg-white p-6 lg:col-span-7 dark:border-slate-800 dark:bg-slate-900">
                    <h2 class="text-base font-bold">Daftar Voucher Aktif</h2>
                    <div class="mt-4 space-y-2.5">
                        <div v-for="v in vouchers" :key="v.id" class="flex items-center justify-between rounded-xl bg-slate-50 p-3 text-xs dark:bg-slate-950">
                            <div>
                                <span class="font-mono font-bold text-indigo-600">{{ v.code }}</span>
                                <span class="ml-2 font-bold">{{ v.name }}</span>
                                <p class="text-slate-500">Min. {{ formatIDR(v.min_purchase_amount) }} • Terpakai {{ v.usage_count }}x</p>
                            </div>
                            <button
                                type="button"
                                :class="['rounded-lg px-3 py-1 font-bold', v.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600']"
                                @click="toggleVoucher(v.id)"
                            >
                                {{ v.is_active ? 'Aktif' : 'Nonaktif' }}
                            </button>
                        </div>
                    </div>
                </section>
            </div>

            <div class="grid gap-6 md:grid-cols-2">
                <!-- Category Manager -->
                <section class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                    <h2 class="text-base font-bold">Kategori ({{ categories.length }})</h2>
                    <form class="mt-3 flex gap-2 text-xs" @submit.prevent="createCategory">
                        <input v-model="categoryForm.name" type="text" required placeholder="Nama kategori baru" class="flex-1 rounded-xl border border-slate-200 px-3 py-2 dark:border-slate-700 dark:bg-slate-800" />
                        <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 font-semibold text-white dark:bg-indigo-600">Tambah</button>
                    </form>
                    <div class="mt-3 flex flex-wrap gap-1.5">
                        <span v-for="c in categories" :key="c.id" class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-medium dark:bg-slate-800">{{ c.name }}</span>
                    </div>
                </section>

                <!-- Brand Manager -->
                <section class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                    <h2 class="text-base font-bold">Merek Partner ({{ brands.length }})</h2>
                    <form class="mt-3 flex gap-2 text-xs" @submit.prevent="createBrand">
                        <input v-model="brandForm.name" type="text" required placeholder="Nama merek" class="flex-1 rounded-xl border border-slate-200 px-3 py-2 dark:border-slate-700 dark:bg-slate-800" />
                        <input v-model="brandForm.country" type="text" placeholder="Negara" class="w-28 rounded-xl border border-slate-200 px-3 py-2 dark:border-slate-700 dark:bg-slate-800" />
                        <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 font-semibold text-white dark:bg-indigo-600">Tambah</button>
                    </form>
                    <div class="mt-3 flex flex-wrap gap-1.5">
                        <span v-for="b in brands" :key="b.id" class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-medium dark:bg-slate-800">{{ b.name }}</span>
                    </div>
                </section>
            </div>
        </div>
    </AdminLayout>
</template>
