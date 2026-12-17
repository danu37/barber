<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Layouts/AdminLayout.vue';
import AppTable from '@/Components/UI/AppTable.vue';
import AppInput from '@/Components/UI/AppInput.vue';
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
    filters: {
        type: Object,
        default: () => ({ date: '', status: '', search: '' }),
    },
});

const toast = useToast();
const filterDate = ref(props.filters.date || props.statistics.date);
const filterStatus = ref(props.filters.status || '');
const searchQuery = ref(props.filters.search || '');
const activeActionKey = ref('');
const confirmAction = ref(null); // { queue, type: 'skip' | 'cancel' }
const localVoiceEnabled = ref(true);
let pollTimer = null;
let searchDebounce = null;

const isSubmitting = computed(() => activeActionKey.value !== '');
const hasActiveServing = computed(() => props.statistics.serving > 0);

const statusTabs = computed(() => [
    { value: '', label: 'Semua', count: props.statistics.total },
    { value: 'waiting', label: 'Menunggu', count: props.statistics.waiting },
    { value: 'called', label: 'Dipanggil', count: props.statistics.called },
    { value: 'serving', label: 'Dilayani', count: props.statistics.serving },
    { value: 'completed', label: 'Selesai', count: props.statistics.completed },
    { value: 'cancelled', label: 'Dibatalkan', count: props.statistics.cancelled },
    { value: 'skipped', label: 'Dilewati', count: props.statistics.skipped },
]);

const columns = [
    { key: 'queue_number', label: 'Nomor Antrean' },
    { key: 'customer', label: 'Nama Pelanggan' },
    { key: 'whatsapp', label: 'WhatsApp' },
    { key: 'registered_at', label: 'Waktu Pendaftaran' },
    { key: 'status', label: 'Status' },
    { key: 'actions', label: 'Tombol Aksi', align: 'right' },
];

function applyFilters() {
    router.get(
        '/admin/queues',
        {
            date: filterDate.value || undefined,
            status: filterStatus.value || undefined,
            search: searchQuery.value.trim() || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        }
    );
}

function selectStatusTab(statusValue) {
    filterStatus.value = statusValue;
    applyFilters();
}

function onSearchInput() {
    if (searchDebounce) clearTimeout(searchDebounce);
    searchDebounce = setTimeout(() => {
        applyFilters();
    }, 300);
}

function resetFilters() {
    filterStatus.value = '';
    searchQuery.value = '';
    applyFilters();
}

function formatTime(isoString) {
    if (!isoString) return '—';
    try {
        return new Date(isoString).toLocaleTimeString('id-ID', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
        });
    } catch {
        return '—';
    }
}

function executeAction(queue, action) {
    if (isSubmitting.value) return;

    if ((action === 'call' || action === 'recall') && localVoiceEnabled.value) {
        unlockAudioAndSpeech();
    }

    activeActionKey.value = `${queue.id}-${action}`;
    router.post(`/admin/queues/${queue.id}/${action}`, {}, {
        preserveScroll: true,
        onSuccess: () => {
            if ((action === 'call' || action === 'recall') && localVoiceEnabled.value) {
                announceQueueCall(queue.queue_number, queue.customer?.name);
            }
        },
        onError: (errors) => {
            const firstErr = Object.values(errors)[0];
            if (firstErr) toast.error(firstErr);
        },
        onFinish: () => {
            activeActionKey.value = '';
            confirmAction.value = null;
        },
    });
}

function openConfirm(queue, type) {
    if (isSubmitting.value) return;
    confirmAction.value = { queue, type };
}

function handleConfirmedAction() {
    if (!confirmAction.value) return;
    executeAction(confirmAction.value.queue, confirmAction.value.type);
}

onMounted(() => {
    pollTimer = setInterval(() => {
        if (!isSubmitting.value && !confirmAction.value) {
            router.reload({
                only: ['statistics', 'queues'],
                preserveScroll: true,
                preserveState: true,
            });
        }
    }, 5000);
});

onUnmounted(() => {
    if (pollTimer) clearInterval(pollTimer);
    if (searchDebounce) clearTimeout(searchDebounce);
});
</script>

<template>
    <Head title="Manajemen Antrean" />

    <AdminLayout
        title="Manajemen Antrean"
        subtitle="Kelola pemanggilan, pelayanan, pembatalan, dan pencarian antrean pelanggan"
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
                @click="localVoiceEnabled = !localVoiceEnabled"
            >
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M11 5L6 9H2v6h4l5 4V5z" />
                    <path v-if="localVoiceEnabled" d="M15.54 8.46a5 5 0 010 7.07" />
                    <line v-else x1="23" y1="9" x2="17" y2="15" />
                </svg>
                <span>{{ localVoiceEnabled ? 'Suara Aktif' : 'Suara Mati' }}</span>
            </button>
        </template>
        <!-- Filter Toolbar: Search (Nama & Nomor Antrean) + Date + Status Filter Pills -->
        <div class="mb-5 space-y-4 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs sm:p-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                <div class="flex-1">
                    <AppInput
                        v-model="searchQuery"
                        label="Cari Antrean"
                        placeholder="Ketik nomor antrean (mis. A001) atau nama pelanggan..."
                        @update:model-value="onSearchInput"
                    >
                        <template #icon>
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="11" cy="11" r="8" />
                                <line x1="21" y1="21" x2="16.65" y2="16.65" />
                            </svg>
                        </template>
                    </AppInput>
                </div>

                <div class="sm:w-48">
                    <AppInput
                        v-model="filterDate"
                        type="date"
                        label="Tanggal"
                        @update:model-value="applyFilters"
                    />
                </div>

                <AppButton
                    v-if="filterStatus || searchQuery"
                    type="button"
                    variant="soft"
                    size="md"
                    @click="resetFilters"
                >
                    Reset Filter
                </AppButton>
            </div>

            <!-- 7 Required Status Filter Tabs -->
            <div class="flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3.5" role="tablist" aria-label="Filter status antrean">
                <button
                    v-for="tab in statusTabs"
                    :key="tab.value || 'all'"
                    type="button"
                    role="tab"
                    :aria-selected="filterStatus === tab.value"
                    class="inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-semibold transition-colors"
                    :class="
                        filterStatus === tab.value
                            ? 'bg-forest-800 text-white shadow-2xs'
                            : 'bg-offwhite text-slate-600 hover:bg-slate-200/70 hover:text-slate-900'
                    "
                    @click="selectStatusTab(tab.value)"
                >
                    <span>{{ tab.label }}</span>
                    <span
                        class="rounded-full px-1.5 py-0.5 text-[11px] font-bold"
                        :class="
                            filterStatus === tab.value
                                ? 'bg-white/20 text-white'
                                : 'bg-white text-slate-700'
                        "
                    >
                        {{ tab.count }}
                    </span>
                </button>
            </div>
        </div>

        <!-- Active Serving Info Banner when 1 barber is busy -->
        <div
            v-if="statistics.current_serving"
            class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-forest-100 bg-forest-50 px-4 py-3 text-xs text-forest-950"
        >
            <div class="flex items-center gap-2.5">
                <span class="h-2.5 w-2.5 rounded-full bg-emerald-600" />
                <span>
                    Sedang melayani:
                    <strong class="font-extrabold">{{ statistics.current_serving.queue_number }}</strong>
                    &mdash; {{ statistics.current_serving.customer?.name }}
                </span>
            </div>
            <span class="text-slate-600">
                Selesaikan pelayanan aktif sebelum memulai antrean berikutnya.
            </span>
        </div>

        <!-- Queues Table -->
        <div class="rounded-2xl border border-slate-200/80 bg-white shadow-xs">
            <AppTable
                :columns="columns"
                :items="queues"
                empty-title="Tidak ada antrean ditemukan"
                empty-description="Belum ada data antrean yang sesuai dengan tanggal, status, atau kata kunci pencarian."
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
                            <p class="font-semibold text-slate-900">{{ item.customer?.name }}</p>
                            <p v-if="item.customer?.address" class="mt-0.5 max-w-xs truncate text-xs text-slate-500">
                                {{ item.customer.address }}
                            </p>
                        </td>

                        <td class="px-4 py-3.5 text-xs font-semibold text-slate-700 whitespace-nowrap">
                            {{ item.customer?.whatsapp }}
                        </td>

                        <td class="px-4 py-3.5 text-xs text-slate-600 whitespace-nowrap">
                            <div class="font-medium text-slate-800">
                                {{ formatTime(item.created_at) }} WIB
                            </div>
                            <div v-if="item.completed_at" class="text-[11px] text-emerald-700">
                                Selesai {{ formatTime(item.completed_at) }}
                            </div>
                            <div v-else-if="item.started_at" class="text-[11px] text-forest-800">
                                Mulai {{ formatTime(item.started_at) }}
                            </div>
                            <div v-else-if="item.called_at" class="text-[11px] text-blue-700">
                                Dipanggil {{ formatTime(item.called_at) }}
                            </div>
                            <div v-else-if="item.cancelled_at" class="text-[11px] text-rose-600">
                                Batal {{ formatTime(item.cancelled_at) }}
                            </div>
                        </td>

                        <td class="px-4 py-3.5 whitespace-nowrap">
                            <StatusBadge :status="item.status" size="sm" />
                        </td>

                        <td class="px-4 py-3.5 text-right whitespace-nowrap">
                            <div class="inline-flex items-center justify-end gap-1.5">
                                <!-- waiting -> called | skipped | cancelled -->
                                <template v-if="item.status === 'waiting'">
                                    <AppButton
                                        variant="primary"
                                        size="sm"
                                        :disabled="isSubmitting"
                                        :loading="activeActionKey === `${item.id}-call`"
                                        @click="executeAction(item, 'call')"
                                    >
                                        Panggil
                                    </AppButton>
                                    <AppButton
                                        variant="soft"
                                        size="sm"
                                        :disabled="isSubmitting"
                                        @click="openConfirm(item, 'skip')"
                                    >
                                        Lewati
                                    </AppButton>
                                    <AppButton
                                        variant="danger-outline"
                                        size="sm"
                                        :disabled="isSubmitting"
                                        @click="openConfirm(item, 'cancel')"
                                    >
                                        Batalkan
                                    </AppButton>
                                </template>

                                <!-- called -> recall | serving | skipped | cancelled -->
                                <template v-else-if="item.status === 'called'">
                                    <AppButton
                                        variant="outline"
                                        size="sm"
                                        :disabled="isSubmitting"
                                        :loading="activeActionKey === `${item.id}-recall`"
                                        @click="executeAction(item, 'recall')"
                                    >
                                        Panggil Ulang
                                    </AppButton>
                                    <AppButton
                                        variant="primary"
                                        size="sm"
                                        :disabled="isSubmitting || hasActiveServing"
                                        :title="hasActiveServing ? 'Masih ada antrean lain yang sedang dilayani' : 'Mulai pelayanan'"
                                        :loading="activeActionKey === `${item.id}-serve`"
                                        @click="executeAction(item, 'serve')"
                                    >
                                        Mulai Pelayanan
                                    </AppButton>
                                    <AppButton
                                        variant="soft"
                                        size="sm"
                                        :disabled="isSubmitting"
                                        @click="openConfirm(item, 'skip')"
                                    >
                                        Lewati
                                    </AppButton>
                                    <AppButton
                                        variant="danger-outline"
                                        size="sm"
                                        :disabled="isSubmitting"
                                        @click="openConfirm(item, 'cancel')"
                                    >
                                        Batalkan
                                    </AppButton>
                                </template>

                                <!-- serving -> completed -->
                                <template v-else-if="item.status === 'serving'">
                                    <AppButton
                                        variant="secondary"
                                        size="sm"
                                        :disabled="isSubmitting"
                                        :loading="activeActionKey === `${item.id}-complete`"
                                        @click="executeAction(item, 'complete')"
                                    >
                                        Selesaikan
                                    </AppButton>
                                </template>

                                <span v-else class="text-xs text-slate-400">
                                    {{ item.completed_by?.name || item.called_by?.name || 'Selesai diproses' }}
                                </span>
                            </div>
                        </td>
                    </tr>
                </template>
            </AppTable>
        </div>

        <!-- Confirmation Modal for Cancel & Skip -->
        <ConfirmDialog
            :show="Boolean(confirmAction)"
            :title="confirmAction?.type === 'cancel' ? 'Konfirmasi Pembatalan Antrean' : 'Konfirmasi Lewati Antrean'"
            :message="
                confirmAction
                    ? `Apakah Anda yakin ingin ${confirmAction.type === 'cancel' ? 'membatalkan' : 'melewati'} antrean ${confirmAction.queue.queue_number} atas nama ${confirmAction.queue.customer?.name}? Tindakan ini tidak dapat dikembalikan.`
                    : ''
            "
            :confirm-label="confirmAction?.type === 'cancel' ? 'Ya, Batalkan' : 'Ya, Lewati'"
            cancel-label="Batal"
            variant="danger"
            :loading="isSubmitting"
            @cancel="confirmAction = null"
            @confirm="handleConfirmedAction"
        />
    </AdminLayout>
</template>
