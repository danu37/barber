<script setup>
import EmptyState from './EmptyState.vue';
import LoadingState from './LoadingState.vue';

defineProps({
    columns: {
        type: Array,
        default: () => [], // [{ key: 'no', label: 'No', align: 'left|right|center' }]
    },
    items: {
        type: Array,
        default: () => [],
    },
    loading: {
        type: Boolean,
        default: false,
    },
    emptyTitle: {
        type: String,
        default: 'Belum ada data',
    },
    emptyDescription: {
        type: String,
        default: 'Data yang sesuai akan ditampilkan di tabel ini.',
    },
});
</script>

<template>
    <div class="overflow-hidden">
        <LoadingState v-if="loading" skeleton :rows="4" />

        <EmptyState
            v-else-if="!items || items.length === 0"
            :title="emptyTitle"
            :description="emptyDescription"
        >
            <template v-if="$slots['empty-action']" #action>
                <slot name="empty-action" />
            </template>
        </EmptyState>

        <div v-else class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200/80 text-left text-sm">
                <thead>
                    <tr class="text-xs font-semibold text-slate-500">
                        <th
                            v-for="col in columns"
                            :key="col.key"
                            scope="col"
                            class="px-4 py-3 whitespace-nowrap"
                            :class="[
                                col.align === 'right' ? 'text-right' : col.align === 'center' ? 'text-center' : 'text-left',
                            ]"
                        >
                            {{ col.label }}
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white text-slate-800">
                    <slot name="rows" :items="items" />
                </tbody>
            </table>
        </div>
    </div>
</template>
