<script setup>
defineProps({
    label: {
        type: String,
        default: 'Memuat data...',
    },
    rows: {
        type: Number,
        default: 3,
    },
    skeleton: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <div v-if="skeleton" class="space-y-3 p-4" aria-busy="true">
        <div
            v-for="idx in rows"
            :key="idx"
            class="h-11 w-full animate-pulse rounded-xl bg-slate-100"
        />
    </div>

    <div
        v-else
        class="flex flex-col items-center justify-center gap-2.5 py-10 text-slate-500"
        aria-busy="true"
    >
        <svg class="h-6 w-6 animate-spin text-forest-800" viewBox="0 0 24 24" fill="none">
            <circle class="opacity-20" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
            <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z" />
        </svg>
        <span class="text-xs font-medium">{{ label }}</span>
    </div>
</template>
