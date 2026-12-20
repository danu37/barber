<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    type: {
        type: String,
        default: 'button',
    },
    variant: {
        type: String,
        default: 'primary', // primary | secondary | outline | soft | danger | ghost
    },
    size: {
        type: String,
        default: 'md', // xs | sm | md | lg
    },
    loading: {
        type: Boolean,
        default: false,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    block: {
        type: Boolean,
        default: false,
    },
    href: {
        type: String,
        default: null,
    },
});

const variantClasses = computed(() => {
    switch (props.variant) {
        case 'secondary':
            return 'bg-emerald-600 text-white hover:bg-emerald-700 focus-visible:ring-emerald-500 shadow-xs';
        case 'outline':
            return 'bg-white text-forest-800 border border-forest-800/30 hover:bg-forest-50 hover:border-forest-800 focus-visible:ring-forest-700';
        case 'soft':
            return 'bg-slate-100 text-slate-800 border border-slate-200/80 hover:bg-slate-200/70 focus-visible:ring-slate-400';
        case 'danger':
            return 'bg-rose-600 text-white hover:bg-rose-700 focus-visible:ring-rose-500 shadow-xs';
        case 'danger-outline':
            return 'bg-white text-rose-600 border border-rose-200 hover:bg-rose-50 hover:border-rose-300 focus-visible:ring-rose-500';
        case 'ghost':
            return 'bg-transparent text-slate-600 hover:bg-slate-100 hover:text-slate-900 focus-visible:ring-slate-400';
        case 'primary':
        default:
            return 'bg-forest-800 text-white hover:bg-forest-900 focus-visible:ring-forest-700 shadow-xs';
    }
});

const sizeClasses = computed(() => {
    switch (props.size) {
        case 'xs':
            return 'px-2.5 py-1 text-xs rounded-lg gap-1.5';
        case 'sm':
            return 'px-3.5 py-1.5 text-xs font-semibold rounded-lg gap-1.5';
        case 'lg':
            return 'px-5 py-3.5 text-base font-semibold rounded-xl gap-2.5';
        case 'md':
        default:
            return 'px-4 py-2.5 text-sm font-semibold rounded-xl gap-2';
    }
});
</script>

<template>
    <Link
        v-if="href"
        :href="href"
        class="inline-flex items-center justify-center transition-colors duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2"
        :class="[
            variantClasses,
            sizeClasses,
            block ? 'w-full' : '',
            disabled || loading ? 'pointer-events-none opacity-60' : '',
        ]"
    >
        <slot />
    </Link>

    <button
        v-else
        :type="type"
        :disabled="disabled || loading"
        class="inline-flex items-center justify-center transition-colors duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
        :class="[variantClasses, sizeClasses, block ? 'w-full' : '']"
    >
        <svg
            v-if="loading"
            class="h-4 w-4 animate-spin shrink-0"
            viewBox="0 0 24 24"
            fill="none"
            aria-hidden="true"
        >
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
            <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z" />
        </svg>
        <slot />
    </button>
</template>
