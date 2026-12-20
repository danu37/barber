<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Layouts/AdminLayout.vue';
import AppTable from '@/Components/UI/AppTable.vue';
import AppInput from '@/Components/UI/AppInput.vue';
import AppSelect from '@/Components/UI/AppSelect.vue';
import AppButton from '@/Components/UI/AppButton.vue';
import AppModal from '@/Components/UI/AppModal.vue';
import StatusBadge from '@/Components/UI/StatusBadge.vue';

const props = defineProps({
    customer: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({ date: '', status: '' }),
    },
});

const filterDate = ref(props.filters.date || '');
const filterStatus = ref(props.filters.status || '');
const selectedQueue = ref(null);

const statusOptions = [
    { value: '', label: 'Semua Status' },
    { value: 'completed', label: 'Selesai' },
    { value: 'waiting', label: 'Menunggu' },
    { value: 'called', label: 'Dipanggil' },
    { value: 'serving', label: 'Sedang Dilayani' },
    { value: 'skipped', label: 'Dilewati' },
    { value: 'cancelled', label: 'Dibatalkan' },
];

const columns = [
    { key: 'queue_date', label: 'Tanggal' },
    { key: 'queue_number', label: 'No. Antrean' },
    { key: 'status', label: 'Status' },
    { key: 'duration', label: 'Durasi Pelayanan' },
    { key: 'operator', label: 'Dilayani Oleh' },
    { key: 'detail', label: 'Detail', align: 'right' },
];

function applyFilters() {
    router.get(
        `/admin/customers/${props.customer.id}`,
        {
            date: filterDate.value || undefined,
            status: filterStatus.value || undefined,
        },
        { preserveState: true, preserveScroll: true }
    );
}

function resetFilters() {
    filterDate.value = '';
    filterStatus.value = '';
    applyFilters();
}

function formatDate(dateStr) {
    if (!dateStr) return 'Belum memiliki riwayat kunjungan';
    try {
        return new Intl.DateTimeFormat('id-ID', {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        }).format(new Date(`${dateStr.slice(0, 10)}T00:00:00`));
    } catch {
        return dateStr;
    }
}

function formatTime(iso) {
    if (!iso) return '—';
    try {
        return new Date(iso).toLocaleTimeString('id-ID', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
        });
    } catch {
        return '—';
    }
}
</script>

<template>
    <Head :title="`Riwayat Pelanggan — ${customer.name}`" />

    <AdminLayout
        :title="customer.name"
        subtitle="Profil pelanggan dan daftar lengkap riwayat antrean kunjungan"
    >
        <template #header-actions>
            <AppButton href="/admin/customers" variant="soft" size="sm">
                &larr; Daftar Pelanggan
            </AppButton>
        </template>

        <!-- Customer Summary Metrics -->
        <section class="mb-6 grid grid-cols-1 gap-4 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <p class="text-xs font-medium text-slate-500">Nama Pelanggan</p>
                <p class="mt-1 text-base font-extrabold text-slate-900">{{ customer.name }}</p>
                <p v-if="customer.address" class="mt-0.5 text-xs text-slate-500">{{ customer.address }}</p>
            </div>

            <div>
                <p class="text-xs font-medium text-slate-500">Nomor WhatsApp</p>
                <p class="mt-1 text-base font-bold text-slate-900">{{ customer.whatsapp }}</p>
            </div>

            <div>
                <p class="text-xs font-medium text-slate-500">Total Kunjungan</p>
                <p class="mt-1 text-base font-extrabold text-forest-800">
                    {{ customer.completed_visits_count ?? 0 }}x Selesai
                </p>
                <p class="text-xs text-slate-500">Total {{ customer.queues_count ?? 0 }} antrean tercatat</p>
            </div>

            <div>
                <p class="text-xs font-medium text-slate-500">Tanggal Kunjungan Terakhir</p>
                <p class="mt-1 text-sm font-bold text-slate-900">
                    {{ formatDate(customer.last_visit_date) }}
                </p>
            </div>
        </section>

        <!-- Queue History Card with Date & Status Filter -->
        <section class="rounded-2xl border border-slate-200/80 bg-white shadow-xs">
            <div class="flex flex-col gap-3 border-b border-slate-100 px-6 py-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">
                        Daftar Riwayat Antrean ({{ customer.queues?.length || 0 }})
                    </h2>
                    <p class="text-xs text-slate-500">
                        Riwayat kunjungan tersimpan permanen dan dapat difilter berdasarkan tanggal
                    </p>
                </div>

                <div class="flex flex-wrap items-end gap-2.5">
                    <AppInput
                        v-model="filterDate"
                        type="date"
                        label="Filter Tanggal"
                        @update:model-value="applyFilters"
                    />
                    <AppSelect
                        v-model="filterStatus"
                        label="Status"
                        :options="statusOptions"
                        @update:model-value="applyFilters"
                    />
                    <AppButton
                        v-if="filters.date || filters.status"
                        variant="soft"
                        size="md"
                        @click="resetFilters"
                    >
                        Reset
                    </AppButton>
                </div>
            </div>

            <AppTable
                :columns="columns"
                :items="customer.queues || []"
                empty-title="Belum ada riwayat antrean"
                empty-description="Pelanggan ini belum memiliki riwayat kunjungan atau tidak ada data pada tanggal yang dipilih."
            >
                <template #rows="{ items }">
                    <tr v-for="q in items" :key="q.id" class="hover:bg-slate-50/70 transition-colors">
                        <td class="px-4 py-3.5 text-xs font-semibold text-slate-700 whitespace-nowrap">
                            {{ formatDate(q.queue_date) }}
                        </td>
                        <td class="px-4 py-3.5 font-extrabold text-slate-900 whitespace-nowrap">
                            {{ q.queue_number }}
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            <StatusBadge :status="q.status" size="sm" />
                        </td>
                        <td class="px-4 py-3.5 text-xs text-slate-600 whitespace-nowrap">
                            {{ q.duration_minutes !== null && q.duration_minutes !== undefined ? `${q.duration_minutes} menit` : '—' }}
                        </td>
                        <td class="px-4 py-3.5 text-xs text-slate-600">
                            {{ q.completed_by?.name || q.called_by?.name || '—' }}
                        </td>
                        <td class="px-4 py-3.5 text-right whitespace-nowrap">
                            <AppButton
                                variant="ghost"
                                size="xs"
                                @click="selectedQueue = q"
                            >
                                Detail Waktu
                            </AppButton>
                        </td>
                    </tr>
                </template>
            </AppTable>
        </section>

        <!-- Detail Visit Modal -->
        <AppModal
            :show="Boolean(selectedQueue)"
            :title="selectedQueue ? `Detail Antrean ${selectedQueue.queue_number}` : 'Detail Riwayat'"
            max-width="md"
            @close="selectedQueue = null"
        >
            <div v-if="selectedQueue" class="space-y-3 text-xs">
                <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                    <span class="text-slate-500">Tanggal Kunjungan</span>
                    <span class="font-bold text-slate-900">{{ formatDate(selectedQueue.queue_date) }}</span>
                </div>
                <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                    <span class="text-slate-500">Status Akhir</span>
                    <StatusBadge :status="selectedQueue.status" size="sm" />
                </div>
                <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                    <span class="text-slate-500">Waktu Pendaftaran</span>
                    <span class="font-semibold text-slate-800">{{ formatTime(selectedQueue.created_at) }}</span>
                </div>
                <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                    <span class="text-slate-500">Waktu Dipanggil</span>
                    <span class="font-semibold text-slate-800">{{ formatTime(selectedQueue.called_at) }}</span>
                </div>
                <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                    <span class="text-slate-500">Waktu Mulai Pelayanan</span>
                    <span class="font-semibold text-slate-800">{{ formatTime(selectedQueue.started_at) }}</span>
                </div>
                <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                    <span class="text-slate-500">Waktu Selesai</span>
                    <span class="font-semibold text-slate-800">{{ formatTime(selectedQueue.completed_at) }}</span>
                </div>
                <div v-if="selectedQueue.cancelled_at" class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                    <span class="text-slate-500">Waktu Dibatalkan</span>
                    <span class="font-semibold text-rose-700">{{ formatTime(selectedQueue.cancelled_at) }}</span>
                </div>
                <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                    <span class="text-slate-500">Durasi Pelayanan</span>
                    <span class="font-bold text-forest-800">
                        {{ selectedQueue.duration_minutes !== null ? `${selectedQueue.duration_minutes} menit` : '—' }}
                    </span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-slate-500">Operator Admin</span>
                    <span class="font-semibold text-slate-800">
                        {{ selectedQueue.completed_by?.name || selectedQueue.called_by?.name || '—' }}
                    </span>
                </div>
            </div>

            <template #footer>
                <AppButton variant="soft" size="sm" @click="selectedQueue = null">
                    Tutup
                </AppButton>
            </template>
        </AppModal>
    </AdminLayout>
</template>
