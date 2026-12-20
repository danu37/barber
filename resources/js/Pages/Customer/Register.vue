<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import CustomerLayout from '@/Components/Layouts/CustomerLayout.vue';
import AppInput from '@/Components/UI/AppInput.vue';
import AppButton from '@/Components/UI/AppButton.vue';
import StatusBadge from '@/Components/UI/StatusBadge.vue';
import { useToast } from '@/composables/useToast';

const props = defineProps({
    qrToken: {
        type: String,
        required: true,
    },
    barbershop: {
        type: Object,
        required: true,
    },
});

const toast = useToast();

const form = useForm({
    name: '',
    whatsapp: '',
    address: '',
});

function submit() {
    if (!props.barbershop.is_open || form.processing) return;

    form.post(`/register/${props.qrToken}`, {
        preserveScroll: true,
        onError: (errors) => {
            const firstMessage = Object.values(errors)[0];
            if (firstMessage) {
                toast.error(firstMessage);
            }
        },
    });
}
</script>

<template>
    <Head title="Ambil Nomor Antrean" />

    <CustomerLayout :shop-name="barbershop.shop_name">
        <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs sm:p-8">
            <div class="text-center">
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">
                    Ambil Nomor Antrean
                </h1>
                <p class="mt-1.5 text-sm text-slate-500">
                    Isi data diri Anda untuk mendapatkan nomor antrean
                </p>
            </div>

            <!-- Closed Shop Alert -->
            <div
                v-if="!barbershop.is_open"
                class="mt-6 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-center"
            >
                <div class="mb-2 flex justify-center">
                    <StatusBadge status="closed" />
                </div>
                <p class="text-sm font-bold text-rose-900">
                    Maaf, Barbershop Sedang Tutup
                </p>
                <p class="mt-1 text-xs text-rose-700">
                    Jam operasional: {{ barbershop.opening_time?.slice(0, 5) }} – {{ barbershop.closing_time?.slice(0, 5) }} WIB.
                    Silakan kembali saat barbershop beroperasi.
                </p>
            </div>

            <!-- Business Rule Validation Banner (e.g. shop closed during submit) -->
            <div
                v-if="form.errors.shop"
                class="mt-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-700"
            >
                {{ form.errors.shop }}
            </div>

            <!-- Registration Form matching Screen 2 of BarberQueue Mockup -->
            <form class="mt-6 space-y-4" @submit.prevent="submit">
                <AppInput
                    v-model="form.name"
                    variant="boxed"
                    label="Nama Lengkap"
                    placeholder="Contoh: Budi Santoso"
                    autocomplete="name"
                    required
                    :disabled="!barbershop.is_open || form.processing"
                    :error="form.errors.name"
                >
                    <template #icon>
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2" />
                            <circle cx="12" cy="7" r="4" />
                        </svg>
                    </template>
                </AppInput>

                <AppInput
                    v-model="form.whatsapp"
                    variant="boxed"
                    type="tel"
                    label="Nomor WhatsApp"
                    placeholder="Contoh: 081234567890"
                    autocomplete="tel"
                    required
                    :disabled="!barbershop.is_open || form.processing"
                    :error="form.errors.whatsapp"
                >
                    <template #icon>
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z" />
                        </svg>
                    </template>
                </AppInput>

                <AppInput
                    v-model="form.address"
                    variant="boxed"
                    label="Alamat (Opsional)"
                    placeholder="Contoh: Jl. Melati No. 12"
                    autocomplete="street-address"
                    :disabled="!barbershop.is_open || form.processing"
                    :error="form.errors.address"
                >
                    <template #icon>
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 9.5L12 3l9 6.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1V9.5z" />
                        </svg>
                    </template>
                </AppInput>

                <div class="pt-2">
                    <AppButton
                        type="submit"
                        variant="primary"
                        size="lg"
                        block
                        :loading="form.processing"
                        :disabled="!barbershop.is_open"
                    >
                        <span>Dapatkan Nomor Antrean</span>
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M3 10a.75.75 0 01.75-.75h10.638L10.23 5.29a.75.75 0 111.04-1.08l5.5 5.25a.75.75 0 010 1.08l-5.5 5.25a.75.75 0 11-1.04-1.08l4.158-3.96H3.75A.75.75 0 013 10z" clip-rule="evenodd" />
                        </svg>
                    </AppButton>
                </div>
            </form>
        </div>

        <p class="mt-5 text-center text-xs text-slate-400">
            {{ barbershop.address }} &bull; Buka {{ barbershop.opening_time?.slice(0, 5) }}–{{ barbershop.closing_time?.slice(0, 5) }} WIB
        </p>
    </CustomerLayout>
</template>
