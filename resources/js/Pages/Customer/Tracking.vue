<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import CustomerLayout from '@/Components/Layouts/CustomerLayout.vue';
import BrandLogo from '@/Components/UI/BrandLogo.vue';
import StatusBadge from '@/Components/UI/StatusBadge.vue';
import { useToast } from '@/composables/useToast';

const props = defineProps({
    queue: {
        type: Object,
        required: true,
    },
    justRegistered: {
        type: Boolean,
        default: false,
    },
});

const page = usePage();
const toast = useToast();

const liveQueue = ref({ ...props.queue });
const showRegisteredBanner = ref(props.justRegistered);
const isRefreshing = ref(false);
const pollError = ref(false);
let pollingTimer = null;

const barbershopInfo = computed(() => {
    return liveQueue.value.barbershop || page.props.barbershopGlobal || null;
});

const shopName = computed(() => barbershopInfo.value?.shop_name || 'KuproyCut');

const steps = [
    { key: 'waiting', label: 'Menunggu' },
    { key: 'called', label: 'Dipanggil' },
    { key: 'serving', label: 'Dilayani' },
    { key: 'completed', label: 'Selesai' },
];

const activeStepIndex = computed(() => {
    return steps.findIndex((s) => s.key === liveQueue.value.status);
});

const isTerminalStatus = computed(() => {
    return ['completed', 'skipped', 'cancelled'].includes(liveQueue.value.status);
});

const estimatedWaitText = computed(() => {
    if (liveQueue.value.status === 'serving') return 'Sedang dilayani';
    if (liveQueue.value.status === 'called') {
        return liveQueue.value.queues_ahead > 0
            ? (liveQueue.value.has_historical_average
                ? `± ${liveQueue.value.estimated_wait_minutes} menit`
                : `Perkiraan ± ${liveQueue.value.estimated_wait_minutes} menit`)
            : 'Segera menuju kursi';
    }
    if (liveQueue.value.status !== 'waiting') return '—';

    if (liveQueue.value.queues_ahead === 0) {
        return 'Segera dipanggil';
    }

    return liveQueue.value.has_historical_average
        ? `± ${liveQueue.value.estimated_wait_minutes} menit`
        : `Perkiraan ± ${liveQueue.value.estimated_wait_minutes} menit`;
});

const estimationBasisNote = computed(() => {
    if (!['waiting', 'called'].includes(liveQueue.value.status) || liveQueue.value.queues_ahead === 0) {
        return '';
    }

    if (liveQueue.value.has_historical_average) {
        return `Dihitung dari rata-rata durasi pelayanan historis (${liveQueue.value.average_service_minutes} menit/pelanggan).`;
    }

    return 'Perkiraan waktu kasar (data durasi pelayanan historis belum mencukupi).';
});

const statusHintMessage = computed(() => {
    switch (liveQueue.value.status) {
        case 'waiting':
            if (liveQueue.value.queues_ahead === 0) {
                return 'Tidak ada antrean menunggu di depan Anda. Mohon bersiap untuk segera dipanggil.';
            }
            return liveQueue.value.has_historical_average
                ? `Masih ada ${liveQueue.value.queues_ahead} antrean aktif di depan Anda dengan estimasi tunggu ± ${liveQueue.value.estimated_wait_minutes} menit.`
                : `Masih ada ${liveQueue.value.queues_ahead} antrean aktif di depan Anda (perkiraan tunggu ± ${liveQueue.value.estimated_wait_minutes} menit).`;
        case 'called':
            return 'Nomor antrean Anda sedang dipanggil! Silakan segera menuju kursi barbershop.';
        case 'serving':
            return 'Anda sedang dilayani oleh barber kami.';
        case 'completed':
            return 'Pelayanan telah selesai. Terima kasih telah berkunjung!';
        case 'skipped':
            return 'Antrean Anda dilewati karena belum hadir saat dipanggil. Silakan konfirmasi ke barber di lokasi.';
        case 'cancelled':
            return 'Antrean ini telah dibatalkan.';
        default:
            return '';
    }
});

async function fetchStatus(manual = false) {
    if (isRefreshing.value) return;
    isRefreshing.value = true;

    try {
        const previousStatus = liveQueue.value.status;
        const { data } = await axios.get(`/queue/${liveQueue.value.access_token}/status`);
        // Merge lightweight polling payload while preserving static initial props
        liveQueue.value = {
            ...liveQueue.value,
            ...data,
        };
        pollError.value = false;

        if (previousStatus !== data.status) {
            if (data.status === 'called') {
                toast.info(`Nomor ${data.queue_number} sedang dipanggil!`, 'Giliran Anda');
            } else if (data.status === 'serving') {
                toast.success('Pelayanan potong rambut Anda dimulai.', 'Sedang Dilayani');
            } else if (data.status === 'completed') {
                toast.success('Pelayanan selesai. Terima kasih!', 'Selesai');
            }
        } else if (manual) {
            toast.info('Status antrean telah diperbarui.');
        }

        if (['completed', 'skipped', 'cancelled'].includes(data.status) && pollingTimer) {
            clearInterval(pollingTimer);
            pollingTimer = null;
        }
    } catch {
        pollError.value = true;
        if (manual) {
            toast.error('Gagal memuat pembaruan status. Periksa koneksi internet Anda.');
        }
    } finally {
        isRefreshing.value = false;
    }
}

onMounted(() => {
    if (!isTerminalStatus.value) {
        pollingTimer = setInterval(() => {
            fetchStatus(false);
        }, 5000);
    }
});

onUnmounted(() => {
    if (pollingTimer) {
        clearInterval(pollingTimer);
    }
});
</script>

<template>
    <Head :title="`Pantau Antrean ${liveQueue.queue_number}`" />

    <CustomerLayout :show-centered-brand="false" max-width="lg">
        <div class="space-y-4">
            <!-- Celebratory Registration Banner shown immediately after registering -->
            <div
                v-if="showRegisteredBanner"
                class="flex items-start justify-between gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-emerald-950 shadow-2xs"
            >
                <div class="flex items-center gap-3">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12" />
                        </svg>
                    </span>
                    <div>
                        <p class="text-xs font-extrabold text-emerald-900">
                            Pendaftaran Berhasil!
                        </p>
                        <p class="text-xs text-emerald-800">
                            Halaman ini memperbarui posisi antrean Anda secara otomatis setiap 5 detik.
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    class="rounded-lg p-1 text-emerald-700 hover:bg-emerald-100"
                    aria-label="Tutup pesan"
                    @click="showRegisteredBanner = false"
                >
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                    </svg>
                </button>
            </div>

            <!-- Main Tracking Card -->
            <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-xs sm:p-8">
                <!-- Top Header Bar -->
                <div class="flex items-center justify-between gap-3 pb-5">
                    <BrandLogo :name="shopName" size="sm" />

                    <div class="flex items-center gap-2 text-right">
                        <div class="text-[11px] leading-tight text-slate-500">
                            <span class="block">Terakhir diperbarui:</span>
                            <span class="font-semibold text-slate-700">{{ liveQueue.last_updated }}</span>
                        </div>

                        <button
                            type="button"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 disabled:opacity-50"
                            :disabled="isRefreshing"
                            title="Perbarui status sekarang"
                            aria-label="Perbarui status antrean"
                            @click="fetchStatus(true)"
                        >
                            <svg
                                class="h-4 w-4"
                                :class="isRefreshing ? 'animate-spin text-forest-800' : ''"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2.1"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            >
                                <path d="M21 12a9 9 0 11-2.64-6.36" />
                                <polyline points="21 3 21 9 15 9" />
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Main Ticket & Status Split Box -->
                <div class="grid grid-cols-1 divide-y divide-slate-200/80 rounded-2xl border border-slate-200/90 bg-white sm:grid-cols-2 sm:divide-x sm:divide-y-0">
                    <div class="flex flex-col items-center justify-center px-5 py-6 text-center">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Nomor Antrean</span>
                        <span class="mt-1.5 text-5xl font-extrabold tracking-tight text-slate-900 sm:text-6xl">
                            {{ liveQueue.queue_number }}
                        </span>
                        <span class="mt-2 truncate max-w-full text-sm font-bold text-forest-800">
                            {{ liveQueue.customer_name }}
                        </span>
                    </div>

                    <div class="flex flex-col items-center justify-center px-5 py-6 text-center">
                        <span class="mb-3 text-xs font-semibold uppercase tracking-wider text-slate-500">Status Antrean</span>
                        <StatusBadge :status="liveQueue.status" size="lg" show-icon />
                        <span class="mt-2.5 text-xs text-slate-500">
                            Tanggal: {{ liveQueue.queue_date }}
                        </span>
                    </div>
                </div>

                <!-- Queue Position, Currently Serving & Estimated Wait Strip -->
                <div class="mt-4 grid grid-cols-3 gap-2.5 rounded-2xl border border-slate-200/70 bg-offwhite p-3.5 text-center">
                    <div>
                        <span class="block text-[11px] font-medium text-slate-500">Sedang Dilayani</span>
                        <span class="mt-1 inline-block rounded-lg bg-forest-800 px-2.5 py-0.5 text-sm font-extrabold text-white">
                            {{ liveQueue.currently_serving_number || '—' }}
                        </span>
                    </div>

                    <div class="border-x border-slate-200/80 px-2">
                        <span class="block text-[11px] font-medium text-slate-500">Antrean di Depan</span>
                        <span class="mt-1 block text-base font-extrabold text-slate-900">
                            {{ liveQueue.queues_ahead }} orang
                        </span>
                    </div>

                    <div>
                        <span class="block text-[11px] font-medium text-slate-500">Estimasi Tunggu</span>
                        <span class="mt-1 block text-xs sm:text-sm font-extrabold text-slate-900">
                            {{ estimatedWaitText }}
                        </span>
                    </div>
                </div>

                <p v-if="estimationBasisNote" class="mt-2 text-center text-[11px] text-slate-500">
                    {{ estimationBasisNote }}
                </p>

                <!-- 4-Step Horizontal Progress Stepper -->
                <div v-if="activeStepIndex !== -1" class="mt-6 px-1 sm:px-3">
                    <div class="relative flex items-center justify-between">
                        <div class="absolute top-4 right-5 left-5 h-0.5 bg-slate-200" aria-hidden="true" />
                        <div
                            class="absolute top-4 left-5 h-0.5 bg-emerald-500 transition-all duration-300"
                            :style="{
                                width: `calc((100% - 2.5rem) * ${activeStepIndex / (steps.length - 1)})`,
                            }"
                            aria-hidden="true"
                        />

                        <div
                            v-for="(step, idx) in steps"
                            :key="step.key"
                            class="relative z-10 flex flex-col items-center gap-2"
                        >
                            <span
                                class="flex h-8 w-8 items-center justify-center rounded-full border-2 transition-colors"
                                :class="[
                                    idx <= activeStepIndex
                                        ? 'border-emerald-500 bg-emerald-500 text-white'
                                        : 'border-slate-300 bg-white text-slate-300',
                                ]"
                            >
                                <svg
                                    v-if="idx <= activeStepIndex"
                                    class="h-4 w-4"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="3"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <polyline points="20 6 9 17 4 12" />
                                </svg>
                                <span v-else class="h-2 w-2 rounded-full bg-slate-300" />
                            </span>

                            <span
                                class="text-xs"
                                :class="
                                    idx === activeStepIndex
                                        ? 'font-bold text-slate-900'
                                        : idx < activeStepIndex
                                          ? 'font-semibold text-emerald-700'
                                          : 'font-medium text-slate-400'
                                "
                            >
                                {{ step.label }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Bottom Status Info Banner -->
                <div
                    class="mt-6 flex items-center justify-center gap-2.5 rounded-2xl border px-4 py-3.5 text-center"
                    :class="[
                        liveQueue.status === 'called'
                            ? 'border-blue-200 bg-blue-50 text-blue-900'
                        : liveQueue.status === 'cancelled' || liveQueue.status === 'skipped'
                          ? 'border-amber-200 bg-amber-50 text-amber-900'
                          : 'border-forest-100 bg-forest-50 text-slate-800',
                    ]"
                >
                    <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-forest-800 text-[11px] font-bold text-white">
                        i
                    </span>
                    <p class="text-xs font-semibold sm:text-sm">
                        {{ statusHintMessage }}
                    </p>
                </div>

                <p v-if="pollError" class="mt-2.5 text-center text-[11px] text-amber-600">
                    Koneksi sempat terputus. Sistem tetap mencoba memperbarui otomatis setiap 5 detik.
                </p>

                <!-- Barbershop Information Card -->
                <div
                    v-if="barbershopInfo"
                    class="mt-6 rounded-2xl border border-slate-200/80 bg-offwhite p-4 text-xs text-slate-600"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <p class="font-bold text-slate-900">
                                {{ barbershopInfo.shop_name }}
                            </p>
                            <StatusBadge
                                :status="barbershopInfo.is_open ? 'open' : 'closed'"
                                size="sm"
                            />
                        </div>
                        <span class="font-medium text-slate-500">
                            Jam Buka: {{ barbershopInfo.opening_time }} – {{ barbershopInfo.closing_time }} WIB
                        </span>
                    </div>
                    <p v-if="barbershopInfo.address" class="mt-1.5 text-slate-500">
                        {{ barbershopInfo.address }}
                    </p>
                </div>

                <!-- Footer Navigation Links -->
                <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4 text-xs">
                    <Link
                        :href="`/queue/${liveQueue.access_token}/history`"
                        class="font-semibold text-forest-800 hover:underline"
                    >
                        Riwayat Kunjungan Saya &rarr;
                    </Link>

                    <Link href="/" class="font-medium text-slate-500 hover:text-slate-800">
                        Kembali ke Beranda
                    </Link>
                </div>
            </div>
        </div>
    </CustomerLayout>
</template>
