<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import BrandLogo from '@/Components/UI/BrandLogo.vue';
import ToastNotification from '@/Components/UI/ToastNotification.vue';

const props = defineProps({
    shopName: {
        type: String,
        default: '',
    },
    showCenteredBrand: {
        type: Boolean,
        default: true,
    },
    maxWidth: {
        type: String,
        default: 'md', // md | lg | xl
    },
});

const page = usePage();

const resolvedShopName = computed(() => {
    return props.shopName || page.props.barbershopGlobal?.shop_name || 'BarberQueue';
});

const containerClass = computed(() => {
    switch (props.maxWidth) {
        case 'xl':
            return 'max-w-3xl';
        case 'lg':
            return 'max-w-xl';
        case 'md':
        default:
            return 'max-w-md';
    }
});
</script>

<template>
    <div class="relative min-h-screen overflow-hidden bg-offwhite text-slate-800 flex flex-col justify-center py-8 px-4 sm:px-6">
        <!-- Subtle organic sage corner wave accents matching BarberQueue mockup -->
        <div
            class="pointer-events-none absolute -top-24 -left-24 h-72 w-96 rounded-full bg-forest-100/70 blur-2xl"
            aria-hidden="true"
        />
        <div
            class="pointer-events-none absolute -top-20 -right-20 h-60 w-72 rounded-full bg-emerald-100/60 blur-2xl"
            aria-hidden="true"
        />
        <div
            class="pointer-events-none absolute -bottom-24 -right-16 h-72 w-96 rounded-full bg-forest-100/70 blur-2xl"
            aria-hidden="true"
        />

        <ToastNotification />

        <main class="relative z-10 mx-auto w-full" :class="containerClass">
            <div v-if="showCenteredBrand" class="mb-6 flex justify-center">
                <BrandLogo :name="resolvedShopName" centered size="md" />
            </div>

            <slot />
        </main>
    </div>
</template>
