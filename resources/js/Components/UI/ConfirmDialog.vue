<script setup>
import AppModal from './AppModal.vue';
import AppButton from './AppButton.vue';

defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    title: {
        type: String,
        default: 'Konfirmasi Tindakan',
    },
    message: {
        type: String,
        default: 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
    },
    confirmLabel: {
        type: String,
        default: 'Ya, Lanjutkan',
    },
    cancelLabel: {
        type: String,
        default: 'Batal',
    },
    variant: {
        type: String,
        default: 'primary', // primary | danger
    },
    loading: {
        type: Boolean,
        default: false,
    },
});

defineEmits(['confirm', 'cancel']);
</script>

<template>
    <AppModal
        :show="show"
        :title="title"
        max-width="sm"
        :closeable="!loading"
        @close="$emit('cancel')"
    >
        <div class="flex items-start gap-3.5">
            <span
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full"
                :class="
                    variant === 'danger'
                        ? 'bg-rose-100 text-rose-600'
                        : 'bg-forest-50 text-forest-800'
                "
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10" />
                    <line x1="12" y1="8" x2="12" y2="12" />
                    <line x1="12" y1="16" x2="12.01" y2="16" />
                </svg>
            </span>
            <p class="text-sm leading-relaxed text-slate-600">
                {{ message }}
            </p>
        </div>

        <template #footer>
            <AppButton
                variant="soft"
                size="sm"
                :disabled="loading"
                @click="$emit('cancel')"
            >
                {{ cancelLabel }}
            </AppButton>
            <AppButton
                :variant="variant === 'danger' ? 'danger' : 'primary'"
                size="sm"
                :loading="loading"
                @click="$emit('confirm')"
            >
                {{ confirmLabel }}
            </AppButton>
        </template>
    </AppModal>
</template>
