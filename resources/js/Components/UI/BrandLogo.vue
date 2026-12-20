<script setup>
defineProps({
    name: {
        type: String,
        default: 'BarberQueue',
    },
    light: {
        type: Boolean,
        default: false,
    },
    centered: {
        type: Boolean,
        default: false,
    },
    size: {
        type: String,
        default: 'md', // sm | md | lg
    },
});
</script>

<template>
    <div
        class="inline-flex items-center"
        :class="[
            centered ? 'flex-col gap-2 text-center' : 'gap-2.5',
        ]"
    >
        <!-- Crossed Barber Scissors & Comb SVG Icon matching mockup -->
        <span
            class="inline-flex shrink-0 items-center justify-center"
            :class="[
                light ? 'text-emerald-300' : 'text-forest-800',
                size === 'lg' ? 'h-11 w-11' : size === 'sm' ? 'h-7 w-7' : 'h-9 w-9',
            ]"
            aria-hidden="true"
        >
            <svg viewBox="0 0 36 36" fill="none" class="h-full w-full" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <!-- Diagonal Barber Comb -->
                <path d="M7 29L27 9" />
                <path d="M22 6L29 13" />
                <path d="M19.5 8.5L22.5 11.5" />
                <path d="M17 11L20 14" />
                <path d="M14.5 13.5L17.5 16.5" />
                <path d="M12 16L15 19" />
                <!-- Crossed Scissors -->
                <circle cx="9.5" cy="10.5" r="3.2" />
                <circle cx="10.5" cy="25.5" r="3.2" />
                <path d="M12.2 12.6L28.5 27.5" />
                <path d="M13 23.4L28.5 8.5" />
            </svg>
        </span>

        <span
            class="font-extrabold tracking-tight"
            :class="[
                light ? 'text-white' : 'text-forest-900',
                size === 'lg' ? 'text-2xl' : size === 'sm' ? 'text-base' : 'text-xl',
            ]"
        >
            {{ name }}
        </span>
    </div>
</template>
