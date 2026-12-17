<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Layouts/AdminLayout.vue';
import AppTable from '@/Components/UI/AppTable.vue';
import AppButton from '@/Components/UI/AppButton.vue';
import StatusBadge from '@/Components/UI/StatusBadge.vue';
import ConfirmDialog from '@/Components/UI/ConfirmDialog.vue';
import { useToast } from '@/composables/useToast';
import { announceQueueCall, unlockAudioAndSpeech } from '@/utils/voiceAnnouncer';

const props = defineProps({
    statistics: {
        type: Object,
        required: true,
    },
    queues: {
        type: Array,
        default: () => [],
    },
    selectedDate: {
        type: String,
        required: true,
    },
    barbershop: {
        type: Object,
        default: null,
    },
});

const toast = useToast();
const activeActionKey = ref('');
const confirmModal = ref(null); // { queue, type: 'skip' | 'cancel' }
const localVoiceEnabled = ref(true);
let pollInterval = null;

const isSubmitting = computed(() => activeActionKey.value !== '');

const columns = [
    { key: 'queue_number', label: 'No' },
    { key: 'customer', label: 'Pelanggan' },
    { key: 'registered_at', label: 'Daftar' },
    { key: 'status', label: 'Status' },
    { key: 'actions', label: 'Aksi', align: 'right' },
];

const formattedDateLabel = computed(() => {
    try {
        const d = new Date(`${props.selectedDate}T00:00:00`);
        return new Intl.DateTimeFormat('id-ID', {
            weekday: 'short',
            day: 'numeric',
            month: 'short',
            year: 'numeric',
        }).format(d);
    } catch {
        return props.selectedDate;
    }
});

// Show active queues first, followed by the latest registered queues
const recentQueues = computed(() => {
    const priority = { serving: 0, called: 1, waiting: 2, completed: 3, skipped: 4, cancelled: 5 };
    return [...props.queues]
        .sort((a, b) => {
            const diff = (priority[a.status] ?? 9) - (priority[b.status] ?? 9);
            if (diff !== 0) return diff;
            return a.status === 'waiting' || a.status === 'called' ? a.id - b.id : b.id - a.id;
        })
        .slice(0, 8);
});

const currentServingQueue = computed(() => {
    return props.statistics?.current_serving || props.queues.find((q) => q.status === 'serving') || null;
});
const firstCalledQueue = computed(() => props.queues.find((q) => q.status === 'called') || null);
const firstWaitingQueue = computed(() => props.queues.find((q) => q.status === 'waiting') || null);
const skippableQueue = computed(() => firstCalledQueue.value || firstWaitingQueue.value);

function formatTime(isoString) {
    if (!isoString) return '—';
    try {
        return new Date(isoString).toLocaleTimeString('id-ID', {
            hour: '2-digit',
            minute: '2-digit',
        });
    } catch {
        return '—';
    }
}

function onDateChange(event) {
    if (!event.target.value) return;
    router.get('/admin/dashboard', { date: event.target.value }, { preserveState: true });
}

function runQueueAction(queue, actionPath, customKey = '') {
    if (isSubmitting.value) return;

    if ((actionPath === 'call' || actionPath === 'recall') && localVoiceEnabled.value) {
        unlockAudioAndSpeech();
    }

    activeActionKey.value = customKey || `${queue.id}-${actionPath}`;
    router.post(`/admin/queues/${queue.id}/${actionPath}`, {}, {
        preserveScroll: true,
        onSuccess: () => {
            if ((actionPath === 'call' || actionPath === 'recall') && localVoiceEnabled.value) {
                announceQueueCall(queue.queue_number, queue.customer?.name);
            }
        },
        onError: (errors) => {
            const firstErr = Object.values(errors)[0];
            if (firstErr) toast.error(firstErr);
        },
        onFinish: () => {
            activeActionKey.value = '';
            confirmModal.value = null;
        },
    });
}

function handleQuickCallNext() {
    if (isSubmitting.value || !firstWaitingQueue.value) return;

    const targetQueue = firstWaitingQueue.value;
    if (localVoiceEnabled.value) {
        unlockAudioAndSpeech();
    }

    activeActionKey.value = 'quick-call-next';
    router.post('/admin/queues/call-next', {}, {
        preserveScroll: true,
        onSuccess: () => {
            if (localVoiceEnabled.value) {
                announceQueueCall(targetQueue.queue_number, targetQueue.customer?.name);
            }
        },
        onError: (errors) => {
            const firstErr = Object.values(errors)[0];
            if (firstErr) toast.error(firstErr);
        },
        onFinish: () => {
            activeActionKey.value = '';
        },
    });
}

function handleQuickStartServing() {
    if (!firstCalledQueue.value || currentServingQueue.value) return;
    runQueueAction(firstCalledQueue.value, 'serve', 'quick-serve');
}

function handleQuickCompleteServing() {
    if (!currentServingQueue.value) return;
    runQueueAction(currentServingQueue.value, 'complete', 'quick-complete');
}

function openConfirm(queue, type) {
    if (isSubmitting.value || !queue) return;
    confirmModal.value = { queue, type };
}

function executeConfirmedAction() {
    if (!confirmModal.value) return;
    const { queue, type } = confirmModal.value;
    runQueueAction(queue, type, `confirm-${type}-${queue.id}`);
}

onMounted(() => {
    pollInterval = setInterval(() => {
        if (!isSubmitting.value && !confirmModal.value) {
            router.reload({
                only: ['statistics', 'queues', 'barbershop'],
                preserveScroll: true,
                preserveState: true,
            });
        }
    }, 5000);
});

onUnmounted(() => {
    if (pollInterval) clearInterval(pollInterval);
});
</script>

<template>
    <Head title="Dashboard Admin" />

    <AdminLayout
        title="Dashboard"
        subtitle="Ringkasan statistik harian dan kontrol antrean barbershop"
    >
        <template #header-actions>
            <button
                type="button"
                class="inline-flex items-center gap-1.5 rounded-xl border px-3 py-1.5 text-xs font-semibold transition-colors"
                :class="
                    localVoiceEnabled
                        ? 'border-emerald-300 bg-emerald-50 text-emerald-800'
                        : 'border-slate-200 bg-offwhite text-slate-500'
                "
                :title="localVoiceEnabled ? 'Suara panggilan di perangkat ini aktif' : 'Suara panggilan di perangkat ini mati'"
                @click="localVoiceEnabled = !localVoiceEnabled"
            >
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M11 5L6 9H2v6h4l5 4V5z" />
                    <path v-if="localVoiceEnabled" d="M15.54 8.46a5 5 0 010 7.07" />
                    <line v-else x1="23" y1="9" x2="17" y2="15" />
                </svg>
                <span class="hidden sm:inline">{{ localVoiceEnabled ? 'Suara Aktif' : 'Suara Mati' }}</span>
            </button>

            <input
                type="date"
                :value="selectedDate"
                class="rounded-xl border border-slate-200 bg-offwhite px-3 py-1.5 text-xs font-semibold text-slate-700 focus:border-forest-700 focus:outline-none focus:ring-2 focus:ring-forest-700/15"
                aria-label="Pilih tanggal statistik"
                @change="onDateChange"
            />
        </template>

        <!-- Operational Barbershop Info & Currently Serving Highlight Strip -->
        <section class="mb-5 grid grid-cols-1 gap-4 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs sm:p-5 lg:grid-cols-12 lg:items-center">
            <!-- Operational Shop Details -->
            <div class="lg:col-span-7 flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-4 lg:border-r lg:border-b-0 lg:pr-6 lg:pb-0">
                <div class="min-w-0">
                    <div class="flex items-center gap-2.5">
                        <h2 class="truncate text-base font-extrabold text-slate-900">
                            {{ barbershop?.shop_name || 'KuproyCut' }}
                        </h2>
                        <StatusBadge
                            :status="barbershop?.is_open ? 'open' : 'closed'"
                            size="sm"
                        />
                    </div>
                    <p class="mt-1 text-xs text-slate-500">
                        Jam Operasional:
                        <strong class="text-slate-700">
                            {{ barbershop?.opening_time || '09:00' }} – {{ barbershop?.closing_time || '21:00' }} WIB
                        </strong>
                        <span v-if="barbershop?.address"> &bull; {{ barbershop.address }}</span>
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a
                        href="/admin/monitor"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-forest-800 px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-forest-900"
                    >
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="2" y="3" width="20" height="14" rx="2" />
                            <line x1="8" y1="21" x2="16" y2="21" />
                            <line x1="12" y1="17" x2="12" y2="21" />
                        </svg>
                        <span>Buka Layar Monitor</span>
                    </a>
                    <AppButton href="/admin/qrcode" variant="outline" size="xs">
                        QR Code
                    </AppButton>
                    <AppButton href="/admin/settings" variant="soft" size="xs">
                        Pengaturan
                    </AppButton>
                </div>
            </div>

            <!-- Currently Serving Number Highlight -->
            <div class="lg:col-span-5 flex items-center justify-between gap-4 lg:pl-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                        Nomor Sedang Dilayani
                    </p>
                    <p class="mt-0.5 text-sm font-bold text-slate-800">
                        {{
                            currentServingQueue
                                ? currentServingQueue.customer?.name
                                : 'Kursi potong sedang kosong'
                        }}
                    </p>
                </div>

                <div
                    class="flex min-w-24 items-center justify-center rounded-2xl px-4 py-2.5 text-2xl font-extrabold tracking-wide"
                    :class="
                        currentServingQueue
                            ? 'bg-forest-800 text-white shadow-xs'
                            : 'border border-slate-200 bg-offwhite text-slate-400'
                    "
                >
                    {{ currentServingQueue ? currentServingQueue.queue_number : '—' }}
                </div>
            </div>
        </section>

        <!-- 6 Database-Driven Daily Statistics -->
        <section class="grid grid-cols-2 gap-3.5 sm:grid-cols-3 xl:grid-cols-6">
            <!-- 1. Total Antrean Hari Ini -->
            <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-500">Total Hari Ini</span>
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-forest-50 text-forest-800">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2" />
                            <circle cx="9" cy="7" r="4" />
                        </svg>
                    </span>
                </div>
                <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ statistics.total }}</p>
            </div>

            <!-- 2. Menunggu -->
            <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-500">Menunggu</span>
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-50 text-emerald-700">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="9" />
                            <polyline points="12 7 12 12 15 15" />
                        </svg>
                    </span>
                </div>
                <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ statistics.waiting }}</p>
            </div>

            <!-- 3. Dipanggil -->
            <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-500">Dipanggil</span>
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-50 text-blue-700">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M11 5L6 9H2v6h4l5 4V5z" />
                            <path d="M15.54 8.46a5 5 0 010 7.07" />
                        </svg>
                    </span>
                </div>
                <p class="mt-2 text-2xl font-extrabold text-blue-700">{{ statistics.called }}</p>
            </div>

            <!-- 4. Sedang Dilayani -->
            <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-500">Sedang Dilayani</span>
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-forest-100 text-forest-800">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="6" cy="6" r="3" />
                            <circle cx="6" cy="18" r="3" />
                            <line x1="20" y1="4" x2="8.12" y2="15.88" />
                            <line x1="14.47" y1="14.48" x2="20" y2="20" />
                        </svg>
                    </span>
                </div>
                <p class="mt-2 text-2xl font-extrabold text-forest-800">{{ statistics.serving }}</p>
            </div>

            <!-- 5. Selesai -->
            <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-500">Selesai</span>
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                            <polyline points="20 6 9 17 4 12" />
                        </svg>
                    </span>
                </div>
                <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ statistics.completed }}</p>
            </div>

            <!-- 6. Dibatalkan -->
            <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-500">Dibatalkan</span>
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-rose-50 text-rose-600">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="9" />
                            <line x1="15" y1="9" x2="9" y2="15" />
                            <line x1="9" y1="9" x2="15" y2="15" />
                        </svg>
                    </span>
                </div>
                <div class="mt-2 flex items-baseline justify-between">
                    <p class="text-2xl font-extrabold text-rose-700">{{ statistics.cancelled }}</p>
                    <span v-if="statistics.skipped > 0" class="text-[11px] font-medium text-amber-700">
                        Dilewati: {{ statistics.skipped }}
                    </span>
                </div>
            </div>
        </section>

        <!-- Main Grid: Antrean Terbaru Table (Left) + Aksi Cepat Panel (Right) -->
        <section class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-12">
            <!-- Antrean Terbaru -->
            <div class="lg:col-span-8 rounded-2xl border border-slate-200/80 bg-white shadow-xs">
                <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900">
                            Antrean Terbaru
                        </h2>
                        <p class="text-xs text-slate-500">
                            Daftar antrean aktif dan terbaru pada {{ formattedDateLabel }}
                        </p>
                    </div>
                    <Link
                        :href="`/admin/queues?date=${selectedDate}`"
                        class="inline-flex items-center gap-1 text-xs font-semibold text-forest-800 hover:underline"
                    >
                        <span>Kelola Semua</span>
                        <span aria-hidden="true">&rarr;</span>
                    </Link>
                </div>

                <AppTable
                    :columns="columns"
                    :items="recentQueues"
                    empty-title="Belum ada antrean pada tanggal ini"
                    empty-description="Pelanggan yang memindai QR Code akan otomatis tampil di daftar ini."
                >
                    <template #rows="{ items }">
                        <tr
                            v-for="item in items"
                            :key="item.id"
                            class="hover:bg-slate-50/70 transition-colors"
                        >
                            <td class="px-4 py-3.5 font-extrabold text-slate-900 whitespace-nowrap">
                                {{ item.queue_number }}
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-semibold text-slate-800">{{ item.customer?.name }}</p>
                                <p class="text-xs text-slate-500">{{ item.customer?.whatsapp }}</p>
                            </td>
                            <td class="px-4 py-3.5 text-xs text-slate-500 whitespace-nowrap">
                                {{ formatTime(item.created_at) }}
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <StatusBadge :status="item.status" size="sm" />
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <template v-if="item.status === 'waiting'">
                                        <AppButton
                                            variant="outline"
                                            size="sm"
                                            :disabled="isSubmitting"
                                            :loading="activeActionKey === `${item.id}-call`"
                                            @click="runQueueAction(item, 'call')"
                                        >
                                            Panggil
                                        </AppButton>
                                        <AppButton
                                            variant="danger-outline"
                                            size="xs"
                                            :disabled="isSubmitting"
                                            @click="openConfirm(item, 'cancel')"
                                        >
                                            Batal
                                        </AppButton>
                                    </template>

                                    <template v-else-if="item.status === 'called'">
                                        <AppButton
                                            variant="soft"
                                            size="xs"
                                            :disabled="isSubmitting"
                                            :loading="activeActionKey === `${item.id}-recall`"
                                            title="Panggil ulang dengan suara"
                                            @click="runQueueAction(item, 'recall')"
                                        >
                                            Panggil Ulang
                                        </AppButton>
                                        <AppButton
                                            variant="primary"
                                            size="sm"
                                            :disabled="isSubmitting || Boolean(currentServingQueue)"
                                            :title="currentServingQueue ? 'Selesaikan pelayanan aktif terlebih dahulu' : 'Mulai pelayanan'"
                                            :loading="activeActionKey === `${item.id}-serve`"
                                            @click="runQueueAction(item, 'serve')"
                                        >
                                            Mulai
                                        </AppButton>
                                        <AppButton
                                            variant="danger-outline"
                                            size="xs"
                                            :disabled="isSubmitting"
                                            @click="openConfirm(item, 'cancel')"
                                        >
                                            Batal
                                        </AppButton>
                                    </template>

                                    <template v-else-if="item.status === 'serving'">
                                        <AppButton
                                            variant="secondary"
                                            size="sm"
                                            :disabled="isSubmitting"
                                            :loading="activeActionKey === `${item.id}-complete`"
                                            @click="runQueueAction(item, 'complete')"
                                        >
                                            Selesai
                                        </AppButton>
                                    </template>

                                    <span v-else class="text-xs text-slate-400">&mdash;</span>
                                </div>
                            </td>
                        </tr>
                    </template>
                </AppTable>
            </div>

            <!-- Panel Aksi Cepat -->
            <div class="lg:col-span-4 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs flex flex-col justify-between gap-5">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">
                        Aksi Cepat
                    </h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Kontrol urutan pelayanan barber secara langsung
                    </p>

                    <!-- Active Queue Context -->
                    <div class="mt-4 rounded-xl border border-slate-200/80 bg-offwhite p-3.5 text-xs space-y-1.5">
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500">Sedang Dilayani:</span>
                            <span class="font-extrabold text-forest-800">
                                {{
                                    currentServingQueue
                                        ? `${currentServingQueue.queue_number} (${currentServingQueue.customer?.name})`
                                        : 'Tidak ada'
                                }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500">Sedang Dipanggil:</span>
                            <span class="font-bold text-blue-700">
                                {{
                                    firstCalledQueue
                                        ? `${firstCalledQueue.queue_number} (${firstCalledQueue.customer?.name})`
                                        : 'Tidak ada'
                                }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500">Menunggu Berikutnya:</span>
                            <span class="font-bold text-slate-800">
                                {{
                                    firstWaitingQueue
                                        ? `${firstWaitingQueue.queue_number} (${firstWaitingQueue.customer?.name})`
                                        : 'Tidak ada'
                                }}
                            </span>
                        </div>
                    </div>

                    <!-- Quick Action Buttons (Anti-Double-Click Protected) -->
                    <div class="mt-4 space-y-2.5">
                        <AppButton
                            variant="primary"
                            size="lg"
                            block
                            :disabled="isSubmitting || !firstWaitingQueue"
                            :loading="activeActionKey === 'quick-call-next'"
                            @click="handleQuickCallNext"
                        >
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M11 5L6 9H2v6h4l5 4V5z" />
                                <path d="M15.54 8.46a5 5 0 010 7.07" />
                            </svg>
                            <span>
                                {{
                                    firstWaitingQueue
                                        ? `Panggil Pelanggan (${firstWaitingQueue.queue_number})`
                                        : 'Panggil Pelanggan'
                                }}
                            </span>
                        </AppButton>

                        <AppButton
                            variant="soft"
                            size="lg"
                            block
                            :disabled="isSubmitting || !firstCalledQueue || Boolean(currentServingQueue)"
                            :loading="activeActionKey === 'quick-serve'"
                            @click="handleQuickStartServing"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor">
                                <polygon points="6 4 20 12 6 20 6 4" />
                            </svg>
                            <span>
                                {{
                                    firstCalledQueue
                                        ? `Mulai Pelayanan (${firstCalledQueue.queue_number})`
                                        : 'Mulai Pelayanan'
                                }}
                            </span>
                        </AppButton>

                        <AppButton
                            variant="secondary"
                            size="lg"
                            block
                            :disabled="isSubmitting || !currentServingQueue"
                            :loading="activeActionKey === 'quick-complete'"
                            @click="handleQuickCompleteServing"
                        >
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 6 9 17 4 12" />
                            </svg>
                            <span>
                                {{
                                    currentServingQueue
                                        ? `Selesaikan (${currentServingQueue.queue_number})`
                                        : 'Selesaikan Pelayanan'
                                }}
                            </span>
                        </AppButton>

                        <AppButton
                            variant="soft"
                            size="lg"
                            block
                            :disabled="isSubmitting || !skippableQueue"
                            @click="openConfirm(skippableQueue, 'skip')"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor">
                                <polygon points="5 4 15 12 5 20 5 4" />
                                <line x1="19" y1="5" x2="19" y2="19" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" />
                            </svg>
                            <span>
                                {{
                                    skippableQueue
                                        ? `Lewati Antrean (${skippableQueue.queue_number})`
                                        : 'Lewati Antrean'
                                }}
                            </span>
                        </AppButton>
                    </div>
                </div>

                <p class="text-[11px] leading-relaxed text-slate-400">
                    Statistik disinkronkan langsung dari database MySQL setiap 5 detik. Hanya satu antrean yang dapat berstatus sedang dilayani.
                </p>
            </div>
        </section>

        <!-- Confirmation Dialog for Cancel & Skip -->
        <ConfirmDialog
            :show="Boolean(confirmModal)"
            :title="confirmModal?.type === 'cancel' ? 'Konfirmasi Pembatalan Antrean' : 'Konfirmasi Lewati Antrean'"
            :message="
                confirmModal
                    ? `Apakah Anda yakin ingin ${confirmModal.type === 'cancel' ? 'membatalkan' : 'melewati'} antrean ${confirmModal.queue.queue_number} atas nama ${confirmModal.queue.customer?.name}?`
                    : ''
            "
            :confirm-label="confirmModal?.type === 'cancel' ? 'Ya, Batalkan Antrean' : 'Ya, Lewati Antrean'"
            cancel-label="Kembali"
            variant="danger"
            :loading="isSubmitting"
            @cancel="confirmModal = null"
            @confirm="executeConfirmedAction"
        />
    </AdminLayout>
</template>
