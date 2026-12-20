<script setup>
import { computed } from 'vue';

const props = defineProps({
    status: {
        type: String,
        required: true,
    },
    size: {
        type: String,
        default: 'md', // sm | md | lg
    },
    showIcon: {
        type: Boolean,
        default: false,
    },
});

const meta = computed(() => {
    switch (props.status) {
        case 'waiting':
            return {
                label: 'Menunggu',
                classes: 'bg-emerald-100 text-emerald-800 border-emerald-200/60',
            };
        case 'called':
            return {
                label: 'Dipanggil',
                classes: 'bg-blue-100 text-blue-800 border-blue-200/60',
            };
        case 'serving':
            return {
                label: 'Sedang Dilayani',
                classes: 'bg-forest-800 text-white border-forest-800',
            };
        case 'completed':
            return {
                label: 'Selesai',
                classes: 'bg-slate-100 text-slate-700 border-slate-200',
            };
        case 'skipped':
            return {
                label: 'Dilewati',
                classes: 'bg-amber-100 text-amber-800 border-amber-200/60',
            };
        case 'cancelled':
            return {
                label: 'Dibatalkan',
                classes: 'bg-rose-100 text-rose-800 border-rose-200/60',
            };
        case 'open':
            return {
                label: 'Buka',
                classes: 'bg-emerald-100 text-emerald-800 border-emerald-200/60',
            };
        case 'closed':
            return {
                label: 'Tutup',
                classes: 'bg-rose-100 text-rose-800 border-rose-200/60',
            };
        default:
            return {
                label: props.status,
                classes: 'bg-slate-100 text-slate-700 border-slate-200',
            };
    }
});

const sizeClasses = computed(() => {
    switch (props.size) {
        case 'lg':
            return 'px-5 py-2.5 text-base font-bold gap-2';
        case 'sm':
            return 'px-2.5 py-0.5 text-xs font-semibold gap-1';
        case 'md':
        default:
            return 'px-3 py-1 text-xs font-semibold gap-1.5';
    }
});
</script>

<template>
    <span
        class="inline-flex items-center justify-center rounded-full border whitespace-nowrap"
        :class="[meta.classes, sizeClasses]"
    >
        <svg
            v-if="showIcon"
            class="shrink-0"
            :class="size === 'lg' ? 'h-5 w-5' : 'h-3.5 w-3.5'"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
        >
            <template v-if="status === 'completed'">
                <path d="M20 6L9 17l-5-5" />
            </template>
            <template v-else-if="status === 'called'">
                <path d="M11 5L6 9H2v6h4l5 4V5z" />
                <path d="M15.54 8.46a5 5 0 010 7.07" />
            </template>
            <template v-else-if="status === 'serving'">
                <circle cx="6" cy="6" r="3" />
                <circle cx="6" cy="18" r="3" />
                <line x1="20" y1="4" x2="8.12" y2="15.88" />
                <line x1="14.47" y1="14.48" x2="20" y2="20" />
            </template>
            <template v-else>
                <circle cx="12" cy="12" r="9" />
                <polyline points="12 7 12 12 15 14" />
            </template>
        </svg>

        <span>{{ meta.label }}</span>
    </span>
</template>
