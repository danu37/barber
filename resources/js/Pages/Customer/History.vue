<script setup>
import { Head } from '@inertiajs/vue3';
import CustomerLayout from '@/Components/Layouts/CustomerLayout.vue';
import StatusBadge from '@/Components/UI/StatusBadge.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import AppButton from '@/Components/UI/AppButton.vue';

defineProps({
    accessToken: {
        type: String,
        required: true,
    },
    data: {
        type: Object,
        required: true, // { customer_name, masked_whatsapp, total_visits, history: [] }
    },
});
</script>

<template>
    <Head title="Riwayat Kunjungan Saya" />

    <CustomerLayout max-width="lg">
        <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs sm:p-8">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 pb-5">
                <div>
                    <h1 class="text-xl font-extrabold tracking-tight text-slate-900">
                        Riwayat Kunjungan
                    </h1>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ data.customer_name }} &bull; WhatsApp {{ data.masked_whatsapp }}
                    </p>
                </div>

                <div class="rounded-xl bg-forest-50 px-3.5 py-2 text-center">
                    <span class="block text-[11px] font-medium text-slate-500">Total Potong Selesai</span>
                    <span class="text-lg font-extrabold text-forest-800">{{ data.total_visits }}x</span>
                </div>
            </div>

            <EmptyState
                v-if="!data.history || data.history.length === 0"
                title="Belum ada riwayat kunjungan"
                description="Riwayat antrean dan potong rambut Anda akan tercatat di sini."
            />

            <div v-else class="mt-4 divide-y divide-slate-100">
                <div
                    v-for="(item, idx) in data.history"
                    :key="idx"
                    class="flex items-center justify-between gap-4 py-3.5"
                >
                    <div>
                        <div class="flex items-center gap-2.5">
                            <span class="text-sm font-extrabold text-slate-900">
                                {{ item.queue_number }}
                            </span>
                            <span class="text-xs text-slate-500">
                                {{ item.queue_date }}
                            </span>
                        </div>
                    </div>

                    <StatusBadge :status="item.status" size="sm" />
                </div>
            </div>

            <div class="mt-6 border-t border-slate-100 pt-4">
                <AppButton
                    :href="`/queue/${accessToken}`"
                    variant="outline"
                    size="md"
                    block
                >
                    &larr; Kembali ke Pemantauan Antrean
                </AppButton>
            </div>
        </div>
    </CustomerLayout>
</template>
