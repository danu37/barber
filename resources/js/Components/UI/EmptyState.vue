<script setup>
defineProps({
    title: {
        type: String,
        default: 'Belum ada data',
    },
    description: {
        type: String,
        default: 'Data akan muncul di sini setelah tersedia.',
    },
});
</script>

<template>
    <div class="flex flex-col items-center justify-center px-6 py-12 text-center">
        <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-forest-50 text-forest-800">
            <slot name="icon">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="16" rx="2" />
                    <line x1="7" y1="9" x2="17" y2="9" />
                    <line x1="7" y1="13" x2="13" y2="13" />
                </svg>
            </slot>
        </div>

        <h4 class="mt-3.5 text-sm font-bold text-slate-900">
            {{ title }}
        </h4>
        <p class="mt-1 max-w-sm text-xs leading-relaxed text-slate-500">
            {{ description }}
        </p>

        <div v-if="$slots.action" class="mt-4">
            <slot name="action" />
        </div>
    </div>
</template>
