<script setup>
import { Head } from '@inertiajs/vue3';
import CustomerLayout from '@/Components/Layouts/CustomerLayout.vue';
import AppButton from '@/Components/UI/AppButton.vue';

defineProps({
    message: {
        type: String,
        default: 'QR Code pendaftaran tidak valid atau sudah diperbarui.',
    },
});
</script>

<template>
    <Head title="QR Code Tidak Berlaku" />

    <CustomerLayout>
        <div class="rounded-3xl border border-slate-200/80 bg-white p-6 text-center shadow-xs sm:p-8">
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-rose-100 text-rose-600">
                <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10" />
                    <line x1="15" y1="9" x2="9" y2="15" />
                    <line x1="9" y1="9" x2="15" y2="15" />
                </svg>
            </div>

            <h1 class="mt-4 text-xl font-extrabold tracking-tight text-slate-900">
                QR Code Tidak Berlaku
            </h1>
            <p class="mt-2 text-sm leading-relaxed text-slate-600">
                {{ message }}
            </p>

            <div class="mt-5 rounded-xl border border-slate-200/80 bg-offwhite p-3.5 text-xs leading-relaxed text-slate-600">
                Silakan pindai langsung <strong class="text-slate-800">QR Code resmi terbaru</strong> yang tersedia di meja kasir barbershop.
            </div>

            <div class="mt-6">
                <AppButton href="/" variant="outline" size="md" block>
                    Kembali ke Beranda
                </AppButton>
            </div>
        </div>
    </CustomerLayout>
</template>
