<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Cpu, Lock, Mail } from '@lucide/vue';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';

const form = useForm({
    email: '',
    password: '',
    remember: true,
});

function submit(): void {
    form.post(route('login.store'));
}

function fillDemo(email: string): void {
    form.email = email;
    form.password = 'password';
}
</script>

<template>
    <StorefrontLayout>
        <Head title="Masuk ke Akun" />

        <div class="mx-auto flex max-w-md flex-col justify-center px-4 py-12">
            <div class="rounded-3xl border border-slate-200 bg-white p-8 shadow-xl dark:border-slate-800 dark:bg-slate-900">
                <div class="text-center">
                    <div class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-indigo-600 text-white shadow-lg shadow-indigo-600/30">
                        <Cpu class="size-6" />
                    </div>
                    <h1 class="mt-4 text-2xl font-bold">Masuk ke Voltara</h1>
                    <p class="mt-1 text-sm text-slate-500">Kelola pesanan, nomor seri garansi, dan wishlist Anda.</p>
                </div>

                <form class="mt-6 space-y-4" @submit.prevent="submit">
                    <div>
                        <label for="email" class="mb-1 block text-xs font-semibold">Email</label>
                        <div class="relative">
                            <Mail class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                            <input
                                id="email"
                                v-model="form.email"
                                type="email"
                                required
                                autocomplete="email"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pr-3 pl-9 text-sm dark:border-slate-700 dark:bg-slate-800"
                            />
                        </div>
                        <p v-if="form.errors.email" class="mt-1 text-xs text-rose-500">{{ form.errors.email }}</p>
                    </div>

                    <div>
                        <label for="password" class="mb-1 block text-xs font-semibold">Kata Sandi</label>
                        <div class="relative">
                            <Lock class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                            <input
                                id="password"
                                v-model="form.password"
                                type="password"
                                required
                                autocomplete="current-password"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pr-3 pl-9 text-sm dark:border-slate-700 dark:bg-slate-800"
                            />
                        </div>
                        <p v-if="form.errors.password" class="mt-1 text-xs text-rose-500">{{ form.errors.password }}</p>
                    </div>

                    <label class="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300">
                        <input v-model="form.remember" type="checkbox" />
                        <span>Ingat sesi saya</span>
                    </label>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full rounded-xl bg-indigo-600 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:opacity-50"
                    >
                        Masuk Sekarang
                    </button>
                </form>

                <!-- Quick Demo Credentials -->
                <div class="mt-6 rounded-2xl border border-slate-200 bg-slate-50 p-3.5 text-xs dark:border-slate-800 dark:bg-slate-950">
                    <p class="font-semibold text-slate-600 dark:text-slate-300">Akun Demo Cepat (Password: <code>password</code>):</p>
                    <div class="mt-2 flex gap-2">
                        <button
                            type="button"
                            class="flex-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 font-semibold hover:border-indigo-500 dark:border-slate-700 dark:bg-slate-900"
                            @click="fillDemo('budi@voltara.id')"
                        >
                            Isi Pelanggan
                        </button>
                        <button
                            type="button"
                            class="flex-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 font-semibold hover:border-indigo-500 dark:border-slate-700 dark:bg-slate-900"
                            @click="fillDemo('admin@voltara.id')"
                        >
                            Isi Admin
                        </button>
                    </div>
                </div>

                <p class="mt-5 text-center text-xs text-slate-500">
                    Belum punya akun?
                    <Link :href="route('register')" class="font-semibold text-indigo-600 hover:underline">Daftar gratis</Link>
                </p>
            </div>
        </div>
    </StorefrontLayout>
</template>
