<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { CreditCard, MapPin, Plus, ShieldCheck, Truck } from '@lucide/vue';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import type { CartPayload } from '@/types';
import { formatIDR, formatWeight } from '@/utils/format';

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
    courier_note: string | null;
    is_default: boolean;
}

interface ShippingOption {
    code: string;
    courier: string;
    service: string;
    etd: string;
    cost: number;
    insurance_fee: number;
}

interface PaymentOption {
    value: string;
    label: string;
    fee: number;
    supports_installment: boolean;
}

const props = defineProps<{
    cart: CartPayload;
    addresses: Address[];
    shippingOptions: ShippingOption[];
    paymentMethods: PaymentOption[];
}>();

const availableShipping = ref<ShippingOption[]>(props.shippingOptions);
const showAddressModal = ref(false);
const loadingQuotes = ref(false);

const checkoutForm = useForm({
    address_id: props.addresses[0]?.id ?? 0,
    shipping_code: props.shippingOptions[0]?.code ?? '',
    shipping_insurance: true,
    payment_method: props.paymentMethods[0]?.value ?? 'va_bca',
    installment_months: 6,
    customer_notes: '',
});

const addressForm = useForm({
    label: 'Rumah',
    recipient_name: '',
    phone: '',
    province: 'DKI Jakarta',
    city: 'Jakarta Selatan',
    district: '',
    postal_code: '',
    street_address: '',
    courier_note: '',
    is_default: true,
});

const selectedShipping = computed(() =>
    availableShipping.value.find((opt) => opt.code === checkoutForm.shipping_code),
);

const selectedPayment = computed(() =>
    props.paymentMethods.find((m) => m.value === checkoutForm.payment_method),
);

const grandTotal = computed(() => {
    const shippingCost = selectedShipping.value?.cost ?? 0;
    const insurance = checkoutForm.shipping_insurance ? (selectedShipping.value?.insurance_fee ?? 0) : 0;
    const paymentFee = selectedPayment.value?.fee ?? 0;
    return Math.max(0, props.cart.selected_subtotal + shippingCost + insurance + paymentFee - props.cart.discount_amount);
});

async function onSelectAddress(addressId: number): Promise<void> {
    checkoutForm.address_id = addressId;
    loadingQuotes.value = true;
    try {
        const csrf = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
        const res = await fetch(route('checkout.shipping-quotes'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-XSRF-TOKEN': decodeURIComponent(
                    document.cookie
                        .split('; ')
                        .find((row) => row.startsWith('XSRF-TOKEN='))
                        ?.split('=')[1] ?? '',
                ),
            },
            body: JSON.stringify({ address_id: addressId }),
        });
        if (res.ok) {
            const data = await res.json();
            availableShipping.value = data.shippingOptions;
            checkoutForm.shipping_code = data.shippingOptions[0]?.code ?? '';
        }
    } finally {
        loadingQuotes.value = false;
    }
}

function submitNewAddress(): void {
    addressForm.post(route('account.addresses.store'), {
        onSuccess: () => {
            showAddressModal.value = false;
            addressForm.reset();
        },
    });
}

function submitOrder(): void {
    checkoutForm.post(route('checkout.store'));
}
</script>

<template>
    <StorefrontLayout>
        <Head title="Checkout & Pengiriman" />

        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
            <h1 class="text-2xl font-bold">Checkout Pesanan Elektronik</h1>

            <div class="mt-6 grid gap-8 lg:grid-cols-12">
                <div class="space-y-6 lg:col-span-8">
                    <!-- Step 1: Address -->
                    <section class="rounded-3xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="flex items-center gap-2 text-base font-bold">
                                <MapPin class="size-5 text-indigo-600" />
                                1. Alamat Pengiriman
                            </h2>
                            <button
                                type="button"
                                class="inline-flex items-center gap-1 rounded-xl border border-indigo-200 px-3 py-1.5 text-xs font-semibold text-indigo-600 hover:bg-indigo-50 dark:border-indigo-900 dark:text-indigo-400"
                                @click="showAddressModal = true"
                            >
                                <Plus class="size-3.5" />
                                Tambah Alamat
                            </button>
                        </div>

                        <div v-if="addresses.length === 0" class="mt-4 rounded-2xl border border-dashed border-amber-300 bg-amber-50 p-4 text-xs text-amber-800">
                            Anda belum memiliki alamat pengiriman. Klik "Tambah Alamat" di atas untuk melanjutkan.
                        </div>

                        <div v-else class="mt-4 grid gap-3 sm:grid-cols-2">
                            <button
                                v-for="addr in addresses"
                                :key="addr.id"
                                type="button"
                                :class="[
                                    'rounded-2xl border p-4 text-left transition',
                                    checkoutForm.address_id === addr.id
                                        ? 'border-indigo-600 bg-indigo-50/70 ring-2 ring-indigo-600/20 dark:border-indigo-500 dark:bg-indigo-950/30'
                                        : 'border-slate-200 hover:border-slate-300 dark:border-slate-700',
                                ]"
                                @click="onSelectAddress(addr.id)"
                            >
                                <div class="flex items-center justify-between">
                                    <span class="rounded-md bg-slate-900 px-2 py-0.5 text-[11px] font-bold text-white dark:bg-indigo-600">{{ addr.label }}</span>
                                    <span v-if="addr.is_default" class="text-[11px] font-semibold text-emerald-600">Utama</span>
                                </div>
                                <p class="mt-2 text-sm font-bold">{{ addr.recipient_name }} • {{ addr.phone }}</p>
                                <p class="mt-1 text-xs text-slate-600 dark:text-slate-300">
                                    {{ addr.street_address }}, {{ addr.district }}, {{ addr.city }}, {{ addr.province }} {{ addr.postal_code }}
                                </p>
                            </button>
                        </div>
                    </section>

                    <!-- Step 2: Shipping -->
                    <section class="rounded-3xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center justify-between">
                            <h2 class="flex items-center gap-2 text-base font-bold">
                                <Truck class="size-5 text-indigo-600" />
                                2. Kurir & Proteksi Elektronik
                            </h2>
                            <span class="text-xs text-slate-400">Berat paket: {{ formatWeight(cart.selected_weight_grams) }}</span>
                        </div>

                        <div v-if="loadingQuotes" class="mt-4 text-xs text-indigo-600">Menghitung tarif kurir...</div>
                        <div v-else class="mt-4 space-y-2.5">
                            <label
                                v-for="opt in availableShipping"
                                :key="opt.code"
                                :class="[
                                    'flex cursor-pointer items-center justify-between rounded-2xl border p-3.5 transition',
                                    checkoutForm.shipping_code === opt.code
                                        ? 'border-indigo-600 bg-indigo-50/70 dark:border-indigo-500 dark:bg-indigo-950/30'
                                        : 'border-slate-200 dark:border-slate-700',
                                ]"
                            >
                                <div class="flex items-center gap-3">
                                    <input v-model="checkoutForm.shipping_code" type="radio" :value="opt.code" />
                                    <div>
                                        <p class="text-sm font-bold">{{ opt.service }}</p>
                                        <p class="text-xs text-slate-500">Estimasi tiba: {{ opt.etd }}</p>
                                    </div>
                                </div>
                                <span class="text-sm font-bold">{{ formatIDR(opt.cost) }}</span>
                            </label>
                        </div>

                        <label class="mt-4 flex cursor-pointer items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4 dark:border-emerald-900 dark:bg-emerald-950/30">
                            <input v-model="checkoutForm.shipping_insurance" type="checkbox" class="mt-0.5" />
                            <div class="flex-1 text-xs">
                                <div class="flex items-center justify-between font-bold text-emerald-900 dark:text-emerald-200">
                                    <span class="flex items-center gap-1.5">
                                        <ShieldCheck class="size-4 text-emerald-600" />
                                        Asuransi Pengiriman Elektronik & Packing Aman
                                    </span>
                                    <span>{{ formatIDR(selectedShipping?.insurance_fee ?? 0) }}</span>
                                </div>
                                <p class="mt-1 text-emerald-700 dark:text-emerald-300">
                                    Perlindungan 100% nilai barang terhadap kerusakan fisik atau kehilangan selama pengiriman kurir.
                                </p>
                            </div>
                        </label>
                    </section>

                    <!-- Step 3: Payment -->
                    <section class="rounded-3xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                        <h2 class="flex items-center gap-2 text-base font-bold">
                            <CreditCard class="size-5 text-indigo-600" />
                            3. Metode Pembayaran
                        </h2>

                        <div class="mt-4 grid gap-2.5 sm:grid-cols-2">
                            <label
                                v-for="pm in paymentMethods"
                                :key="pm.value"
                                :class="[
                                    'flex cursor-pointer items-center justify-between rounded-2xl border p-3.5 transition',
                                    checkoutForm.payment_method === pm.value
                                        ? 'border-indigo-600 bg-indigo-50/70 dark:border-indigo-500 dark:bg-indigo-950/30'
                                        : 'border-slate-200 dark:border-slate-700',
                                ]"
                            >
                                <div class="flex items-center gap-2.5">
                                    <input v-model="checkoutForm.payment_method" type="radio" :value="pm.value" />
                                    <span class="text-xs font-bold">{{ pm.label }}</span>
                                </div>
                                <span class="text-[11px] text-slate-500">{{ pm.fee > 0 ? `+${formatIDR(pm.fee)}` : 'Gratis' }}</span>
                            </label>
                        </div>

                        <div v-if="selectedPayment?.supports_installment" class="mt-4 rounded-2xl bg-indigo-50 p-4 dark:bg-indigo-950/40">
                            <label class="text-xs font-bold text-indigo-900 dark:text-indigo-200">Pilih Tenor Cicilan 0%</label>
                            <div class="mt-2 grid grid-cols-3 gap-2">
                                <button
                                    v-for="months in [3, 6, 12]"
                                    :key="months"
                                    type="button"
                                    :class="[
                                        'rounded-xl border p-2.5 text-center text-xs font-semibold',
                                        checkoutForm.installment_months === months
                                            ? 'border-indigo-600 bg-indigo-600 text-white'
                                            : 'border-indigo-200 bg-white dark:border-indigo-800 dark:bg-slate-900',
                                    ]"
                                    @click="checkoutForm.installment_months = months"
                                >
                                    {{ months }}x {{ formatIDR(Math.ceil(grandTotal / months)) }}/bln
                                </button>
                            </div>
                        </div>

                        <div class="mt-4">
                            <label class="mb-1 block text-xs font-semibold">Catatan untuk Gudang / Kurir (Opsional)</label>
                            <input
                                v-model="checkoutForm.customer_notes"
                                type="text"
                                placeholder="Mis. Tolong sertakan faktur cetak di dalam paket"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs dark:border-slate-700 dark:bg-slate-800"
                            />
                        </div>
                    </section>
                </div>

                <!-- Summary -->
                <aside class="lg:col-span-4">
                    <div class="sticky top-24 rounded-3xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                        <h2 class="text-lg font-bold">Ringkasan Tagihan</h2>

                        <div class="mt-4 max-h-60 space-y-3 overflow-y-auto pr-1">
                            <div v-for="item in cart.items.filter((i) => i.is_selected)" :key="item.id" class="flex justify-between gap-2 text-xs">
                                <div>
                                    <p class="font-semibold">{{ item.product_name }}</p>
                                    <p class="text-slate-400">{{ item.variant_name }} × {{ item.quantity }}</p>
                                </div>
                                <span class="font-semibold">{{ formatIDR(item.line_total) }}</span>
                            </div>
                        </div>

                        <dl class="mt-4 space-y-2 border-t border-slate-100 pt-4 text-sm dark:border-slate-800">
                            <div class="flex justify-between">
                                <dt class="text-slate-500">Subtotal Produk</dt>
                                <dd>{{ formatIDR(cart.selected_subtotal) }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-slate-500">Ongkos Kirim</dt>
                                <dd>{{ formatIDR(selectedShipping?.cost ?? 0) }}</dd>
                            </div>
                            <div v-if="checkoutForm.shipping_insurance" class="flex justify-between">
                                <dt class="text-slate-500">Asuransi Elektronik</dt>
                                <dd>{{ formatIDR(selectedShipping?.insurance_fee ?? 0) }}</dd>
                            </div>
                            <div v-if="(selectedPayment?.fee ?? 0) > 0" class="flex justify-between">
                                <dt class="text-slate-500">Biaya Layanan</dt>
                                <dd>{{ formatIDR(selectedPayment?.fee ?? 0) }}</dd>
                            </div>
                            <div v-if="cart.discount_amount > 0" class="flex justify-between text-emerald-600">
                                <dt>Diskon Voucher</dt>
                                <dd>-{{ formatIDR(cart.discount_amount) }}</dd>
                            </div>
                            <div class="flex justify-between border-t border-slate-100 pt-3 text-lg font-extrabold dark:border-slate-800">
                                <dt>Total Bayar</dt>
                                <dd class="text-indigo-600 dark:text-indigo-400">{{ formatIDR(grandTotal) }}</dd>
                            </div>
                        </dl>

                        <p v-if="(checkoutForm.errors as Record<string, string>).cart || checkoutForm.errors.address_id" class="mt-3 text-xs text-rose-500">
                            {{ (checkoutForm.errors as Record<string, string>).cart || checkoutForm.errors.address_id }}
                        </p>

                        <button
                            type="button"
                            :disabled="checkoutForm.processing || addresses.length === 0 || !checkoutForm.shipping_code"
                            class="mt-5 w-full rounded-xl bg-indigo-600 py-3.5 text-sm font-semibold text-white shadow-lg shadow-indigo-600/25 transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:bg-slate-300"
                            @click="submitOrder"
                        >
                            Buat Pesanan & Bayar
                        </button>
                    </div>
                </aside>
            </div>
        </div>

        <!-- Modal Tambah Alamat -->
        <ModalDialog :open="showAddressModal" title="Tambah Alamat Pengiriman" @close="showAddressModal = false">
            <form class="space-y-3" @submit.prevent="submitNewAddress">
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="text-xs font-semibold">Label (Rumah/Kantor)</label>
                        <input v-model="addressForm.label" type="text" required class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800" />
                    </div>
                    <div>
                        <label class="text-xs font-semibold">Nama Penerima</label>
                        <input v-model="addressForm.recipient_name" type="text" required class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800" />
                    </div>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="text-xs font-semibold">Nomor HP</label>
                        <input v-model="addressForm.phone" type="tel" required class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800" />
                    </div>
                    <div>
                        <label class="text-xs font-semibold">Provinsi</label>
                        <select v-model="addressForm.province" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800">
                            <option value="DKI Jakarta">DKI Jakarta</option>
                            <option value="Jawa Barat">Jawa Barat</option>
                            <option value="Banten">Banten</option>
                            <option value="Jawa Tengah">Jawa Tengah</option>
                            <option value="Jawa Timur">Jawa Timur</option>
                            <option value="Bali">Bali</option>
                            <option value="Sumatera Utara">Sumatera Utara</option>
                            <option value="Sulawesi Selatan">Sulawesi Selatan</option>
                        </select>
                    </div>
                </div>
                <div class="grid gap-3 sm:grid-cols-3">
                    <input v-model="addressForm.city" type="text" required placeholder="Kota/Kabupaten" class="rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800" />
                    <input v-model="addressForm.district" type="text" required placeholder="Kecamatan" class="rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800" />
                    <input v-model="addressForm.postal_code" type="text" required placeholder="Kode Pos" class="rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800" />
                </div>
                <textarea v-model="addressForm.street_address" rows="2" required placeholder="Nama jalan, nomor rumah, blok/patokan" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800" />
                <button type="submit" :disabled="addressForm.processing" class="w-full rounded-xl bg-indigo-600 py-2.5 text-sm font-semibold text-white">
                    Simpan Alamat
                </button>
            </form>
        </ModalDialog>
    </StorefrontLayout>
</template>
