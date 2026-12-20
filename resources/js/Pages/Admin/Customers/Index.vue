<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AdminLayout from '@/Components/Layouts/AdminLayout.vue';
import AppTable from '@/Components/UI/AppTable.vue';
import AppInput from '@/Components/UI/AppInput.vue';
import AppButton from '@/Components/UI/AppButton.vue';
import AppPagination from '@/Components/UI/AppPagination.vue';

const props = defineProps({
    customers: {
        type: Object,
        required: true, // Paginator
    },
    filters: {
        type: Object,
        default: () => ({ search: '', date: '' }),
    },
});

const search = ref(props.filters.search || '');
const visitDate = ref(props.filters.date || '');

const columns = [
    { key: 'name', label: 'Nama Pelanggan' },
    { key: 'whatsapp', label: 'Nomor WhatsApp' },
    { key: 'total_visits', label: 'Total Kunjungan', align: 'center' },
    { key: 'last_visit_date', label: 'Kunjungan Terakhir' },
    { key: 'actions', label: 'Detail Riwayat', align: 'right' },
];

function applyFilters() {
    router.get(
        '/admin/customers',
        {
            search: search.value.trim() || undefined,
            date: visitDate.value || undefined,
        },
        { preserveState: true, preserveScroll: true }
    );
}

function resetFilters() {
    search.value = '';
    visitDate.value = '';
    applyFilters();
}

function formatDate(dateStr) {
    if (!dateStr) return 'Belum ada kunjungan';
    try {
        return new Intl.DateTimeFormat('id-ID', {
            day: 'numeric',
            month: 'short',
            year: 'numeric',
        }).format(new Date(`${dateStr.slice(0, 10)}T00:00:00`));
    } catch {
        return dateStr;
    }
}
</script>

<template>
    <Head title="Pelanggan & Riwayat Kunjungan" />

    <AdminLayout
        title="Data & Riwayat Pelanggan"
        subtitle="Daftar pelanggan, total kunjungan, tanggal kunjungan terakhir, dan detail riwayat antrean"
    >
        <!-- Search & Date Filter Toolbar -->
        <form
            class="mb-5 grid grid-cols-1 gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs sm:grid-cols-12 sm:items-end"
            @submit.prevent="applyFilters"
        >
            <div class="sm:col-span-6">
                <AppInput
                    v-model="search"
                    label="Cari Pelanggan"
                    placeholder="Nama pelanggan atau nomor WhatsApp..."
                >
                    <template #icon>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="8" />
                            <line x1="21" y1="21" x2="16.65" y2="16.65" />
                        </svg>
                    </template>
                </AppInput>
            </div>

            <div class="sm:col-span-3">
                <AppInput
                    v-model="visitDate"
                    type="date"
                    label="Filter Tanggal Kunjungan"
                />
            </div>

            <div class="sm:col-span-3 flex items-center gap-2">
                <AppButton type="submit" variant="primary" size="md" class="flex-1">
                    Terapkan
                </AppButton>
                <AppButton
                    v-if="filters.search || filters.date"
                    type="button"
                    variant="soft"
                    size="md"
                    @click="resetFilters"
                >
                    Reset
                </AppButton>
            </div>
        </form>

        <!-- Customers Table -->
        <div class="rounded-2xl border border-slate-200/80 bg-white shadow-xs">
            <AppTable
                :columns="columns"
                :items="customers.data"
                empty-title="Tidak ada pelanggan ditemukan"
                empty-description="Belum ada data pelanggan yang sesuai dengan kriteria pencarian atau filter tanggal."
            >
                <template #rows="{ items }">
                    <tr
                        v-for="customer in items"
                        :key="customer.id"
                        class="hover:bg-slate-50/70 transition-colors"
                    >
                        <td class="px-4 py-3.5">
                            <p class="font-semibold text-slate-900">{{ customer.name }}</p>
                            <p v-if="customer.address" class="mt-0.5 max-w-xs truncate text-xs text-slate-500">
                                {{ customer.address }}
                            </p>
                        </td>

                        <td class="px-4 py-3.5 text-xs font-semibold text-slate-700 whitespace-nowrap">
                            {{ customer.whatsapp }}
                        </td>

                        <td class="px-4 py-3.5 text-center whitespace-nowrap">
                            <span class="inline-flex items-center justify-center rounded-full bg-emerald-50 px-3 py-0.5 text-xs font-bold text-emerald-800">
                                {{ customer.completed_visits_count ?? 0 }} selesai
                            </span>
                            <span class="ml-1.5 text-[11px] text-slate-500">
                                ({{ customer.queues_count ?? 0 }} antrean)
                            </span>
                        </td>

                        <td class="px-4 py-3.5 text-xs whitespace-nowrap">
                            <span
                                :class="
                                    customer.last_visit_date
                                        ? 'font-semibold text-slate-800'
                                        : 'italic text-slate-400'
                                "
                            >
                                {{ formatDate(customer.last_visit_date) }}
                            </span>
                        </td>

                        <td class="px-4 py-3.5 text-right whitespace-nowrap">
                            <AppButton
                                :href="`/admin/customers/${customer.id}`"
                                variant="outline"
                                size="sm"
                            >
                                Lihat Detail Riwayat
                            </AppButton>
                        </td>
                    </tr>
                </template>
            </AppTable>

            <AppPagination :paginator="customers" />
        </div>
    </AdminLayout>
</template>
