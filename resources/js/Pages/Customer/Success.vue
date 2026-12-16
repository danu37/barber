<script setup>
import { Head, Link } from '@inertiajs/vue3';
import CustomerLayout from '@/Components/Layouts/CustomerLayout.vue';
import AppButton from '@/Components/UI/AppButton.vue';
import StatusBadge from '@/Components/UI/StatusBadge.vue';

defineProps({
    queue: {
        type: Object,
        required: true,
    },
});
</script>

<template>
    <Head :title="`Antrean ${queue.queue_number} Berhasil`" />

    <CustomerLayout :shop-name="queue.barbershop?.shop_name">
        <div class="rounded-3xl border border-slate-200/80 bg-white p-6 text-center shadow-xs sm:p-8">
            <div class="relative mx-auto flex h-20 w-24 items-center justify-center">
                <span class="absolute left-0 top-3 h-1 w-3.5 rotate-12 rounded-full bg-emerald-400" aria-hidden="true" />
                <span class="absolute left-0 bottom-4 h-1 w-3.5 -rotate-12 rounded-full bg-emerald-500" aria-hidden="true" />
                <span class="absolute right-0 top-3 h-1 w-3.5 -rotate-12 rounded-full bg-emerald-400" aria-hidden="true" />
                <span class="absolute right-0 bottom-4 h-1 w-3.5 rotate-12 rounded-full bg-amber-300" aria-hidden="true" />

                <div class="flex h-16 w-16 items-center justify-center rounded-full bg-emerald-500 text-white shadow-sm">
                    <svg class="h-9 w-9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12" />
                    </svg>
                </div>
            </div>

            <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-slate-900">
                Pendaftaran Berhasil!
            </h1>
            <p class="mt-1 text-sm font-semibold text-slate-700">
                {{ queue.customer_name }}
            </p>

            <!-- Large Forest Green Queue Number Banner -->
            <div class="mt-4 rounded-2xl bg-forest-800 px-6 py-5 text-white shadow-xs">
                <span class="block text-xs font-medium uppercase tracking-wider text-emerald-200">
                    Nomor Antrean Anda
                </span>
                <span class="mt-1 block text-5xl font-extrabold tracking-wider sm:text-6xl">
                    {{ queue.queue_number }}
                </span>
            </div>

            <div class="mt-4 flex flex-wrap items-center justify-center gap-3 text-xs font-semibold text-slate-700">
                <StatusBadge :status="queue.status" size="sm" />
                <span>&bull;</span>
                <span>{{ queue.queues_ahead }} antrean di depan</span>
                <span>&bull;</span>
                <span>
                    {{
                        queue.queues_ahead === 0
                            ? 'Segera dipanggil'
                            : `Estimasi ± ${queue.estimated_wait_minutes} menit`
                    }}
                </span>
            </div>

            <div class="mt-4 flex items-center gap-3 rounded-xl border border-forest-100 bg-forest-50 px-4 py-3 text-left">
                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-forest-800 text-xs font-bold text-white">
                    i
                </span>
                <p class="text-xs leading-relaxed text-slate-700">
                    Mohon menunggu giliran Anda. Anda akan dipanggil melalui layar pemantauan antrean.
                </p>
            </div>

            <div
                v-if="queue.barbershop"
                class="mt-4 rounded-xl border border-slate-200/70 bg-offwhite px-4 py-3 text-left text-xs text-slate-600"
            >
                <p class="font-bold text-slate-800">{{ queue.barbershop.shop_name }}</p>
                <p class="mt-0.5">{{ queue.barbershop.address }} &bull; {{ queue.barbershop.opening_time }}–{{ queue.barbershop.closing_time }} WIB</p>
            </div>

            <div class="mt-6 space-y-2.5">
                <AppButton
                    :href="`/queue/${queue.access_token}`"
                    variant="primary"
                    size="lg"
                    block
                >
                    <span>Pantau Status Antrean</span>
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M3 10a.75.75 0 01.75-.75h10.638L10.23 5.29a.75.75 0 111.04-1.08l5.5 5.25a.75.75 0 010 1.08l-5.5 5.25a.75.75 0 11-1.04-1.08l4.158-3.96H3.75A.75.75 0 013 10z" clip-rule="evenodd" />
                    </svg>
                </AppButton>

                <AppButton
                    href="/"
                    variant="outline"
                    size="md"
                    block
                >
                    <span>Kembali ke Beranda</span>
                </AppButton>
            </div>

            <div class="mt-4">
                <Link
                    :href="`/queue/${queue.access_token}/history`"
                    class="text-xs font-semibold text-forest-800 hover:underline"
                >
                    Lihat Riwayat Kunjungan Saya &rarr;
                </Link>
            </div>
        </div>
    </CustomerLayout>
</template>
