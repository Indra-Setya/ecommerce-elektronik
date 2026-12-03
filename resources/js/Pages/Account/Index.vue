<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { Award, Heart, MapPin, Package, Plus, ShieldAlert, Trash2, User } from '@lucide/vue';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import type { SharedPageProps } from '@/types';

interface Address {
    id: number;
    label: string;
    recipient_name: string;
    phone: string;
    province: string;
    city: string;
    district: string;
    postal_code: string;
    street_address: string;
    is_default: boolean;
}

defineProps<{
    addresses: Address[];
    stats: {
        orders_count: number;
        wishlist_count: number;
        rma_count: number;
        loyalty_points: number;
    };
}>();

const page = usePage<SharedPageProps>();
const showAddressModal = ref(false);

const profileForm = useForm({
    name: page.props.auth.user?.name ?? '',
    phone: page.props.auth.user?.phone ?? '',
});

const addressForm = useForm({
    label: 'Rumah',
    recipient_name: '',
    phone: '',
    province: 'DKI Jakarta',
    city: '',
    district: '',
    postal_code: '',
    street_address: '',
    is_default: false,
});

function saveProfile(): void {
    profileForm.patch(route('account.profile.update'), { preserveScroll: true });
}

function addAddress(): void {
    addressForm.post(route('account.addresses.store'), {
        onSuccess: () => {
            showAddressModal.value = false;
            addressForm.reset();
        },
    });
}

function setDefault(id: number): void {
    router.patch(route('account.addresses.default', { address: id }), {}, { preserveScroll: true });
}

function deleteAddress(id: number): void {
    router.delete(route('account.addresses.destroy', { address: id }), { preserveScroll: true });
}
</script>

<template>
    <StorefrontLayout>
        <Head title="Akun Saya" />

        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
            <h1 class="text-2xl font-bold">Portal Akun Pelanggan</h1>

            <!-- Quick Stats -->
            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <Link :href="route('orders.index')" class="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-indigo-400 dark:border-slate-800 dark:bg-slate-900">
                    <Package class="size-5 text-indigo-600" />
                    <p class="mt-3 text-2xl font-extrabold">{{ stats.orders_count }}</p>
                    <p class="text-xs text-slate-500">Total Pesanan</p>
                </Link>
                <Link :href="route('wishlist.index')" class="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-indigo-400 dark:border-slate-800 dark:bg-slate-900">
                    <Heart class="size-5 text-rose-500" />
                    <p class="mt-3 text-2xl font-extrabold">{{ stats.wishlist_count }}</p>
                    <p class="text-xs text-slate-500">Produk Wishlist</p>
                </Link>
                <Link :href="route('rma.index')" class="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-indigo-400 dark:border-slate-800 dark:bg-slate-900">
                    <ShieldAlert class="size-5 text-amber-500" />
                    <p class="mt-3 text-2xl font-extrabold">{{ stats.rma_count }}</p>
                    <p class="text-xs text-slate-500">Tiket Klaim Garansi (RMA)</p>
                </Link>
                <div class="rounded-2xl border border-indigo-200 bg-indigo-50/70 p-5 dark:border-indigo-900 dark:bg-indigo-950/30">
                    <Award class="size-5 text-indigo-600 dark:text-indigo-400" />
                    <p class="mt-3 text-2xl font-extrabold text-indigo-700 dark:text-indigo-300">{{ stats.loyalty_points.toLocaleString('id-ID') }}</p>
                    <p class="text-xs text-indigo-600 dark:text-indigo-400">Voltara Loyalty Points</p>
                </div>
            </div>

            <div class="mt-8 grid gap-8 lg:grid-cols-12">
                <!-- Profile -->
                <section class="rounded-3xl border border-slate-200 bg-white p-6 lg:col-span-5 dark:border-slate-800 dark:bg-slate-900">
                    <h2 class="flex items-center gap-2 text-base font-bold">
                        <User class="size-5 text-indigo-600" />
                        Informasi Profil
                    </h2>
                    <form class="mt-4 space-y-4" @submit.prevent="saveProfile">
                        <div>
                            <label class="text-xs font-semibold">Nama Lengkap</label>
                            <input v-model="profileForm.name" type="text" required class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800" />
                        </div>
                        <div>
                            <label class="text-xs font-semibold">Email</label>
                            <input :value="page.props.auth.user?.email" type="email" disabled class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-500 dark:border-slate-800 dark:bg-slate-950" />
                        </div>
                        <div>
                            <label class="text-xs font-semibold">Nomor HP</label>
                            <input v-model="profileForm.phone" type="tel" required class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800" />
                        </div>
                        <button type="submit" :disabled="profileForm.processing" class="rounded-xl bg-indigo-600 px-5 py-2.5 text-xs font-semibold text-white">
                            Simpan Profil
                        </button>
                    </form>
                </section>

                <!-- Addresses -->
                <section class="rounded-3xl border border-slate-200 bg-white p-6 lg:col-span-7 dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center justify-between">
                        <h2 class="flex items-center gap-2 text-base font-bold">
                            <MapPin class="size-5 text-indigo-600" />
                            Daftar Alamat Pengiriman
                        </h2>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 rounded-xl bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white"
                            @click="showAddressModal = true"
                        >
                            <Plus class="size-3.5" />
                            Alamat Baru
                        </button>
                    </div>

                    <div class="mt-4 space-y-3">
                        <div
                            v-for="addr in addresses"
                            :key="addr.id"
                            class="flex flex-col justify-between gap-3 rounded-2xl border border-slate-200 p-4 sm:flex-row sm:items-center dark:border-slate-800"
                        >
                            <div class="text-xs">
                                <div class="flex items-center gap-2">
                                    <span class="rounded bg-slate-900 px-2 py-0.5 font-bold text-white dark:bg-indigo-600">{{ addr.label }}</span>
                                    <span v-if="addr.is_default" class="rounded bg-emerald-100 px-2 py-0.5 font-semibold text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">Utama</span>
                                </div>
                                <p class="mt-1.5 text-sm font-bold">{{ addr.recipient_name }} • {{ addr.phone }}</p>
                                <p class="mt-0.5 text-slate-500">{{ addr.street_address }}, {{ addr.district }}, {{ addr.city }}, {{ addr.province }} {{ addr.postal_code }}</p>
                            </div>
                            <div class="flex shrink-0 items-center gap-2">
                                <button
                                    v-if="!addr.is_default"
                                    type="button"
                                    class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold hover:border-indigo-500 dark:border-slate-700"
                                    @click="setDefault(addr.id)"
                                >
                                    Jadikan Utama
                                </button>
                                <button type="button" class="rounded-lg p-1.5 text-slate-400 hover:text-rose-600" @click="deleteAddress(addr.id)">
                                    <Trash2 class="size-4" />
                                </button>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        <ModalDialog :open="showAddressModal" title="Tambah Alamat Baru" @close="showAddressModal = false">
            <form class="space-y-3" @submit.prevent="addAddress">
                <div class="grid gap-3 sm:grid-cols-2">
                    <input v-model="addressForm.label" type="text" required placeholder="Label (Rumah/Kantor)" class="rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800" />
                    <input v-model="addressForm.recipient_name" type="text" required placeholder="Nama Penerima" class="rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800" />
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <input v-model="addressForm.phone" type="tel" required placeholder="No. HP" class="rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800" />
                    <select v-model="addressForm.province" class="rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800">
                        <option value="DKI Jakarta">DKI Jakarta</option>
                        <option value="Jawa Barat">Jawa Barat</option>
                        <option value="Banten">Banten</option>
                        <option value="Jawa Tengah">Jawa Tengah</option>
                        <option value="Jawa Timur">Jawa Timur</option>
                        <option value="Bali">Bali</option>
                    </select>
                </div>
                <div class="grid gap-3 sm:grid-cols-3">
                    <input v-model="addressForm.city" type="text" required placeholder="Kota" class="rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800" />
                    <input v-model="addressForm.district" type="text" required placeholder="Kecamatan" class="rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800" />
                    <input v-model="addressForm.postal_code" type="text" required placeholder="Kode Pos" class="rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800" />
                </div>
                <textarea v-model="addressForm.street_address" rows="2" required placeholder="Alamat lengkap" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800" />
                <button type="submit" :disabled="addressForm.processing" class="w-full rounded-xl bg-indigo-600 py-2.5 text-sm font-semibold text-white">Simpan Alamat</button>
            </form>
        </ModalDialog>
    </StorefrontLayout>
</template>
