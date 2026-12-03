<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { ShieldAlert, Wrench } from '@lucide/vue';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';

const props = defineProps<{
    rmas: Array<{
        id: number;
        rma_number: string;
        order_number: string;
        product_name: string;
        variant_name: string;
        serial_number: string | null;
        issue_category: string;
        description: string;
        resolution_type: string;
        status: string;
        status_label: string;
        admin_notes: string | null;
        created_at: string;
    }>;
    eligibleItems: Array<{
        id: number;
        order_id: number;
        order_number: string;
        product_name: string;
        variant_name: string;
        serial_numbers: string[];
        warranty_expires_at: string | null;
    }>;
}>();

const form = useForm({
    order_item_id: props.eligibleItems[0]?.id ?? 0,
    serial_number: props.eligibleItems[0]?.serial_numbers[0] ?? '',
    issue_category: 'Kerusakan Hardware / Mati Total',
    resolution_type: 'repair',
    description: '',
});

function submitRma(): void {
    form.post(route('rma.store'), {
        onSuccess: () => form.reset('description'),
    });
}
</script>

<template>
    <StorefrontLayout>
        <Head title="Pusat Klaim Garansi & RMA" />

        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
            <h1 class="flex items-center gap-2 text-2xl font-bold">
                <ShieldAlert class="size-6 text-indigo-600" />
                Pusat Klaim Garansi & Retur (RMA)
            </h1>
            <p class="mt-1 text-sm text-slate-500">Ajukan klaim perbaikan, penggantian unit, atau pengecekan garansi resmi berbasis Serial Number.</p>

            <div class="mt-6 grid gap-8 lg:grid-cols-12">
                <section class="rounded-3xl border border-slate-200 bg-white p-6 lg:col-span-5 dark:border-slate-800 dark:bg-slate-900">
                    <h2 class="flex items-center gap-2 text-base font-bold">
                        <Wrench class="size-5 text-indigo-600" />
                        Ajukan Tiket RMA Baru
                    </h2>

                    <div v-if="eligibleItems.length === 0" class="mt-4 rounded-2xl bg-slate-50 p-4 text-xs text-slate-500 dark:bg-slate-950">
                        Belum ada pesanan berstatus Selesai yang memenuhi syarat klaim RMA.
                    </div>

                    <form v-else class="mt-4 space-y-3.5" @submit.prevent="submitRma">
                        <div>
                            <label class="text-xs font-semibold">Pilih Produk & Invoice</label>
                            <select v-model="form.order_item_id" class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800">
                                <option v-for="item in eligibleItems" :key="item.id" :value="item.id">
                                    {{ item.order_number }} — {{ item.product_name }} ({{ item.variant_name }})
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="text-xs font-semibold">Nomor Seri (SN / IMEI)</label>
                            <input v-model="form.serial_number" type="text" placeholder="Contoh: SNY-XM5-ID-99482100" class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 font-mono text-xs dark:border-slate-700 dark:bg-slate-800" />
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label class="text-xs font-semibold">Kategori Kendala</label>
                                <select v-model="form.issue_category" class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800">
                                    <option>Kerusakan Hardware / Mati Total</option>
                                    <option>Layar / Dead Pixel</option>
                                    <option>Baterai / Pengisian Daya</option>
                                    <option>Konektivitas Bluetooth / Wi-Fi</option>
                                    <option>Unit Cacat Saat Diterima (DOA)</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-xs font-semibold">Solusi Diinginkan</label>
                                <select v-model="form.resolution_type" class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800">
                                    <option value="repair">Perbaikan Resmi</option>
                                    <option value="replacement">Tukar Unit Baru</option>
                                    <option value="refund">Pengembalian Dana</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="text-xs font-semibold">Kronologi Kerusakan (Min. 15 karakter)</label>
                            <textarea v-model="form.description" rows="3" required class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800" />
                            <p v-if="form.errors.description" class="mt-1 text-xs text-rose-500">{{ form.errors.description }}</p>
                        </div>

                        <button type="submit" :disabled="form.processing" class="w-full rounded-xl bg-indigo-600 py-2.5 text-xs font-semibold text-white">
                            Kirim Tiket RMA
                        </button>
                    </form>
                </section>

                <section class="space-y-4 lg:col-span-7">
                    <h2 class="text-base font-bold">Riwayat Tiket RMA Anda</h2>
                    <div v-if="rmas.length === 0" class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500 dark:border-slate-700 dark:bg-slate-900">
                        Belum ada pengajuan klaim garansi.
                    </div>
                    <div v-for="rma in rmas" :key="rma.id" class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="font-mono text-xs font-bold text-indigo-600">{{ rma.rma_number }}</span>
                                <h3 class="text-sm font-bold">{{ rma.product_name }} ({{ rma.variant_name }})</h3>
                            </div>
                            <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-800 dark:bg-amber-950 dark:text-amber-300">
                                {{ rma.status_label }}
                            </span>
                        </div>
                        <p class="mt-2 text-xs text-slate-500">
                            Invoice: {{ rma.order_number }} • SN: <code class="font-mono">{{ rma.serial_number || '-' }}</code> • {{ rma.issue_category }}
                        </p>
                        <p class="mt-2 text-xs text-slate-700 dark:text-slate-300">{{ rma.description }}</p>
                        <div v-if="rma.admin_notes" class="mt-3 rounded-xl bg-slate-50 p-3 text-xs dark:bg-slate-950">
                            <strong>Catatan Teknisi Voltara:</strong> {{ rma.admin_notes }}
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </StorefrontLayout>
</template>
