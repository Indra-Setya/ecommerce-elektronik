<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Cpu } from '@lucide/vue';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';

const form = useForm({
    name: '',
    email: '',
    phone: '',
    password: '',
    password_confirmation: '',
});

function submit(): void {
    form.post(route('register.store'));
}
</script>

<template>
    <StorefrontLayout>
        <Head title="Daftar Akun Baru" />

        <div class="mx-auto max-w-md px-4 py-12">
            <div class="rounded-3xl border border-slate-200 bg-white p-8 shadow-xl dark:border-slate-800 dark:bg-slate-900">
                <div class="text-center">
                    <div class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-indigo-600 text-white">
                        <Cpu class="size-6" />
                    </div>
                    <h1 class="mt-4 text-2xl font-bold">Buat Akun Voltara</h1>
                    <p class="mt-1 text-sm text-slate-500">Dapatkan poin loyalitas & pelacakan garansi elektronik.</p>
                </div>

                <form class="mt-6 space-y-4" @submit.prevent="submit">
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Nama Lengkap</label>
                        <input v-model="form.name" type="text" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-800" />
                        <p v-if="form.errors.name" class="mt-1 text-xs text-rose-500">{{ form.errors.name }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Email</label>
                        <input v-model="form.email" type="email" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-800" />
                        <p v-if="form.errors.email" class="mt-1 text-xs text-rose-500">{{ form.errors.email }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Nomor WhatsApp / HP</label>
                        <input v-model="form.phone" type="tel" required placeholder="0812xxxxxxxx" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-800" />
                        <p v-if="form.errors.phone" class="mt-1 text-xs text-rose-500">{{ form.errors.phone }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Kata Sandi (Min. 8 karakter)</label>
                        <input v-model="form.password" type="password" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-800" />
                        <p v-if="form.errors.password" class="mt-1 text-xs text-rose-500">{{ form.errors.password }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Konfirmasi Kata Sandi</label>
                        <input v-model="form.password_confirmation" type="password" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-800" />
                    </div>

                    <button type="submit" :disabled="form.processing" class="w-full rounded-xl bg-indigo-600 py-3 text-sm font-semibold text-white hover:bg-indigo-700">
                        Daftar Akun
                    </button>
                </form>

                <p class="mt-5 text-center text-xs text-slate-500">
                    Sudah memiliki akun?
                    <Link :href="route('login')" class="font-semibold text-indigo-600 hover:underline">Masuk di sini</Link>
                </p>
            </div>
        </div>
    </StorefrontLayout>
</template>
