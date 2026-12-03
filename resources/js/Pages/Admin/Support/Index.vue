<script setup lang="ts">
import { reactive } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps<{
    rmas: Array<{
        id: number;
        rma_number: string;
        customer_name: string;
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
    questions: Array<{
        id: number;
        product_name: string;
        customer_name: string;
        question: string;
        answer: string | null;
        created_at: string;
    }>;
    rmaStatuses: Array<{ value: string; label: string }>;
}>();

const rmaForms = reactive<Record<number, { status: string; admin_notes: string }>>({});
const answerInputs = reactive<Record<number, string>>({});

for (const r of props.rmas) {
    rmaForms[r.id] = { status: r.status, admin_notes: r.admin_notes ?? '' };
}
for (const q of props.questions) {
    answerInputs[q.id] = q.answer ?? '';
}

function saveRma(id: number): void {
    const f = rmaForms[id];
    if (!f) {
        return;
    }
    router.patch(route('admin.rma.update', { rma: id }), f, { preserveScroll: true });
}

function submitAnswer(id: number): void {
    router.patch(route('admin.questions.answer', { question: id }), {
        answer: answerInputs[id] ?? '',
    }, { preserveScroll: true });
}
</script>

<template>
    <AdminLayout>
        <Head title="Kelola RMA & Q&A Produk" />

        <div class="space-y-8">
            <h1 class="text-2xl font-bold">Pusat Layanan Garansi (RMA) & Diskusi Q&A</h1>

            <div class="grid gap-6 lg:grid-cols-2">
                <!-- RMA Claims -->
                <section class="space-y-4">
                    <h2 class="text-base font-bold">Tiket Klaim Garansi & Retur ({{ rmas.length }})</h2>
                    <div v-for="r in rmas" :key="r.id" class="rounded-2xl border border-slate-200 bg-white p-5 text-xs dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center justify-between">
                            <span class="font-mono font-bold text-indigo-600">{{ r.rma_number }}</span>
                            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 font-bold text-amber-800">{{ r.status_label }}</span>
                        </div>
                        <p class="mt-1.5 text-sm font-bold">{{ r.product_name }} ({{ r.variant_name }})</p>
                        <p class="text-slate-500">Pelanggan: {{ r.customer_name }} • Invoice {{ r.order_number }} • SN: {{ r.serial_number || '-' }}</p>
                        <p class="mt-2 rounded-xl bg-slate-50 p-3 dark:bg-slate-950">{{ r.description }}</p>

                        <div v-if="rmaForms[r.id]" class="mt-3 space-y-2">
                            <select v-model="rmaForms[r.id].status" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 dark:border-slate-700 dark:bg-slate-800">
                                <option v-for="s in rmaStatuses" :key="s.value" :value="s.value">{{ s.label }}</option>
                            </select>
                            <textarea v-model="rmaForms[r.id].admin_notes" rows="2" placeholder="Catatan hasil pemeriksaan teknisi..." class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 dark:border-slate-700 dark:bg-slate-800" />
                            <button type="button" class="rounded-xl bg-indigo-600 px-4 py-2 font-semibold text-white" @click="saveRma(r.id)">
                                Perbarui Tiket RMA
                            </button>
                        </div>
                    </div>
                </section>

                <!-- Q&A Moderation -->
                <section class="space-y-4">
                    <h2 class="text-base font-bold">Diskusi Tanya Jawab Produk ({{ questions.length }})</h2>
                    <div v-for="q in questions" :key="q.id" class="rounded-2xl border border-slate-200 bg-white p-5 text-xs dark:border-slate-800 dark:bg-slate-900">
                        <p class="font-bold text-indigo-600">{{ q.product_name }}</p>
                        <p class="mt-1 text-sm font-semibold">{{ q.question }}</p>
                        <p class="mt-0.5 text-slate-400">Oleh {{ q.customer_name }} • {{ q.created_at }}</p>

                        <div class="mt-3 flex gap-2">
                            <input
                                v-model="answerInputs[q.id]"
                                type="text"
                                placeholder="Tulis jawaban teknis resmi..."
                                class="flex-1 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 dark:border-slate-700 dark:bg-slate-800"
                            />
                            <button type="button" class="rounded-xl bg-slate-900 px-4 py-2 font-semibold text-white dark:bg-indigo-600" @click="submitAnswer(q.id)">
                                Jawab
                            </button>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </AdminLayout>
</template>
