<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Layouts/AdminLayout.vue';
import AppTable from '@/Components/UI/AppTable.vue';
import AppInput from '@/Components/UI/AppInput.vue';
import AppSelect from '@/Components/UI/AppSelect.vue';
import AppButton from '@/Components/UI/AppButton.vue';
import AppModal from '@/Components/UI/AppModal.vue';
import AppPagination from '@/Components/UI/AppPagination.vue';
import StatusBadge from '@/Components/UI/StatusBadge.vue';

const props = defineProps({
    history: {
        type: Object,
        required: true, // Paginator
    },
    filters: {
        type: Object,
        default: () => ({ date: '', status: '', search: '' }),
    },
});

const date = ref(props.filters.date || '');
const status = ref(props.filters.status || '');
const search = ref(props.filters.search || '');
const selectedRow = ref(null);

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
    { key: 'customer', label: 'Pelanggan & WhatsApp' },
    { key: 'status', label: 'Status' },
    { key: 'completed_by', label: 'Dilayani Oleh' },
    { key: 'detail', label: 'Detail', align: 'right' },
];

function applyFilters() {
    router.get(
        '/admin/history',
        {
            date: date.value || undefined,
            status: status.value || undefined,
            search: search.value.trim() || undefined,
        },
        { preserveState: true, preserveScroll: true }
    );
}

function resetFilters() {
    date.value = '';
    status.value = '';
    search.value = '';
    applyFilters();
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
    <Head title="Riwayat Kunjungan" />

    <AdminLayout
        title="Riwayat Potong Rambut"
        subtitle="Arsip seluruh transaksi antrean dan riwayat kunjungan pelanggan"
    >
        <!-- Filter Form -->
        <form
            class="mb-5 grid grid-cols-1 gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs sm:grid-cols-4 sm:items-end"
            @submit.prevent="applyFilters"
        >
            <AppInput
                v-model="search"
                label="Cari Pelanggan / Nomor"
                placeholder="Nama, WhatsApp, atau A001..."
            />

            <AppInput
                v-model="date"
                type="date"
                label="Filter Tanggal"
            />

            <AppSelect
                v-model="status"
                label="Filter Status"
                :options="statusOptions"
            />

            <div class="flex items-center gap-2">
                <AppButton type="submit" variant="primary" size="md" class="flex-1">
                    Terapkan
                </AppButton>
                <AppButton
                    v-if="filters.date || filters.status || filters.search"
                    type="button"
                    variant="soft"
                    size="md"
                    @click="resetFilters"
                >
                    Reset
                </AppButton>
            </div>
        </form>

        <!-- History Table -->
        <div class="rounded-2xl border border-slate-200/80 bg-white shadow-xs">
            <AppTable
                :columns="columns"
                :items="history.data"
                empty-title="Belum ada riwayat kunjungan"
                empty-description="Riwayat antrean akan tercatat secara permanen dan tidak dihapus otomatis."
            >
                <template #rows="{ items }">
                    <tr
                        v-for="row in items"
                        :key="row.id"
                        class="hover:bg-slate-50/70 transition-colors"
                    >
                        <td class="px-4 py-3.5 text-xs font-semibold text-slate-700 whitespace-nowrap">
                            {{ row.queue_date?.slice(0, 10) }}
                        </td>
                        <td class="px-4 py-3.5 font-extrabold text-slate-900 whitespace-nowrap">
                            {{ row.queue_number }}
                        </td>
                        <td class="px-4 py-3.5">
                            <Link
                                v-if="row.customer?.id"
                                :href="`/admin/customers/${row.customer.id}`"
                                class="font-semibold text-forest-800 hover:underline"
                            >
                                {{ row.customer?.name }}
                            </Link>
                            <p v-else class="font-semibold text-slate-900">{{ row.customer?.name }}</p>
                            <p class="text-xs text-slate-500">{{ row.customer?.whatsapp }}</p>
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            <StatusBadge :status="row.status" size="sm" />
                        </td>
                        <td class="px-4 py-3.5 text-xs text-slate-600">
                            {{ row.completed_by?.name || row.called_by?.name || '—' }}
                        </td>
                        <td class="px-4 py-3.5 text-right whitespace-nowrap">
                            <AppButton
                                variant="outline"
                                size="xs"
                                @click="selectedRow = row"
                            >
                                Detail Riwayat
                            </AppButton>
                        </td>
                    </tr>
                </template>
            </AppTable>

            <AppPagination :paginator="history" />
        </div>

        <!-- Detail Modal -->
        <AppModal
            :show="Boolean(selectedRow)"
            :title="selectedRow ? `Detail Riwayat ${selectedRow.queue_number}` : 'Detail Riwayat'"
            max-width="md"
            @close="selectedRow = null"
        >
            <div v-if="selectedRow" class="space-y-3 text-xs">
                <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                    <span class="text-slate-500">Pelanggan</span>
                    <span class="font-bold text-slate-900">{{ selectedRow.customer?.name }}</span>
                </div>
                <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                    <span class="text-slate-500">Nomor WhatsApp</span>
                    <span class="font-semibold text-slate-800">{{ selectedRow.customer?.whatsapp }}</span>
                </div>
                <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                    <span class="text-slate-500">Tanggal Antrean</span>
                    <span class="font-semibold text-slate-800">{{ selectedRow.queue_date?.slice(0, 10) }}</span>
                </div>
                <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                    <span class="text-slate-500">Status</span>
                    <StatusBadge :status="selectedRow.status" size="sm" />
                </div>
                <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                    <span class="text-slate-500">Waktu Daftar</span>
                    <span class="font-semibold text-slate-800">{{ formatTime(selectedRow.created_at) }}</span>
                </div>
                <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                    <span class="text-slate-500">Waktu Dipanggil</span>
                    <span class="font-semibold text-slate-800">{{ formatTime(selectedRow.called_at) }}</span>
                </div>
                <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                    <span class="text-slate-500">Waktu Mulai Dilayani</span>
                    <span class="font-semibold text-slate-800">{{ formatTime(selectedRow.started_at) }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-slate-500">Waktu Selesai</span>
                    <span class="font-semibold text-slate-800">{{ formatTime(selectedRow.completed_at) }}</span>
                </div>
            </div>

            <template #footer>
                <AppButton
                    v-if="selectedRow?.customer?.id"
                    :href="`/admin/customers/${selectedRow.customer.id}`"
                    variant="outline"
                    size="sm"
                >
                    Profil Pelanggan
                </AppButton>
                <AppButton variant="soft" size="sm" @click="selectedRow = null">
                    Tutup
                </AppButton>
            </template>
        </AppModal>
    </AdminLayout>
</template>
