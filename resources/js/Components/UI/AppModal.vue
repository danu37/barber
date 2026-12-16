<script setup>
import { onMounted, onUnmounted, watch } from 'vue';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    title: {
        type: String,
        default: '',
    },
    maxWidth: {
        type: String,
        default: 'md', // sm | md | lg | xl
    },
    closeable: {
        type: Boolean,
        default: true,
    },
});

const emit = defineEmits(['close']);

function close() {
    if (props.closeable) {
        emit('close');
    }
}

function handleKeydown(event) {
    if (event.key === 'Escape' && props.show) {
        close();
    }
}

watch(
    () => props.show,
    (isOpen) => {
        if (typeof document !== 'undefined') {
            document.body.style.overflow = isOpen ? 'hidden' : '';
        }
    }
);

onMounted(() => window.addEventListener('keydown', handleKeydown));
onUnmounted(() => {
    window.removeEventListener('keydown', handleKeydown);
    if (typeof document !== 'undefined') {
        document.body.style.overflow = '';
    }
});

const widthClass = {
    sm: 'max-w-sm',
    md: 'max-w-md',
    lg: 'max-w-lg',
    xl: 'max-w-2xl',
};
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition ease-out duration-150"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition ease-in duration-100"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="show"
                class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6"
                role="dialog"
                aria-modal="true"
            >
                <div
                    class="fixed inset-0 bg-slate-900/45 backdrop-blur-[1px]"
                    @click="close"
                />

                <div
                    class="relative z-10 w-full overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl"
                    :class="widthClass[maxWidth] || 'max-w-md'"
                >
                    <div
                        v-if="title || $slots.header"
                        class="flex items-center justify-between border-b border-slate-100 px-6 py-4"
                    >
                        <slot name="header">
                            <h3 class="text-base font-bold text-slate-900">
                                {{ title }}
                            </h3>
                        </slot>

                        <button
                            v-if="closeable"
                            type="button"
                            class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                            aria-label="Tutup modal"
                            @click="close"
                        >
                            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                            </svg>
                        </button>
                    </div>

                    <div class="px-6 py-5">
                        <slot />
                    </div>

                    <div
                        v-if="$slots.footer"
                        class="flex items-center justify-end gap-2.5 border-t border-slate-100 bg-slate-50/60 px-6 py-3.5"
                    >
                        <slot name="footer" />
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
