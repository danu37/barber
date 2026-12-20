<script setup>
import { watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { useToast } from '@/composables/useToast';

const page = usePage();
const { toasts, success, error, dismiss } = useToast();

watch(
    () => page.props.flash,
    (flash) => {
        if (flash?.success) {
            success(flash.success);
        }
        if (flash?.error) {
            error(flash.error);
        }
    },
    { deep: true, immediate: true }
);
</script>

<template>
    <div
        class="pointer-events-none fixed top-4 right-4 z-50 flex w-full max-w-sm flex-col gap-2.5 px-4 sm:px-0 no-print"
        aria-live="polite"
    >
        <TransitionGroup
            enter-active-class="transition ease-out duration-200"
            enter-from-class="translate-y-2 opacity-0"
            enter-to-class="translate-y-0 opacity-100"
            leave-active-class="transition ease-in duration-150"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-for="toast in toasts"
                :key="toast.id"
                class="pointer-events-auto flex items-start gap-3 rounded-2xl border bg-white p-4 shadow-lg"
                :class="[
                    toast.type === 'error'
                        ? 'border-rose-200'
                        : toast.type === 'info'
                          ? 'border-blue-200'
                          : 'border-emerald-200',
                ]"
            >
                <span
                    class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full"
                    :class="[
                        toast.type === 'error'
                            ? 'bg-rose-100 text-rose-600'
                            : toast.type === 'info'
                              ? 'bg-blue-100 text-blue-600'
                              : 'bg-emerald-100 text-emerald-700',
                    ]"
                >
                    <svg v-if="toast.type === 'error'" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.28 7.22a.75.75 0 00-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 101.06 1.06L10 11.06l1.72 1.72a.75.75 0 101.06-1.06L11.06 10l1.72-1.72a.75.75 0 00-1.06-1.06L10 8.94 8.28 7.22z" clip-rule="evenodd" />
                    </svg>
                    <svg v-else class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" />
                    </svg>
                </span>

                <div class="min-w-0 flex-1">
                    <p v-if="toast.title" class="text-xs font-bold text-slate-900">
                        {{ toast.title }}
                    </p>
                    <p class="mt-0.5 text-xs leading-relaxed text-slate-600">
                        {{ toast.message }}
                    </p>
                </div>

                <button
                    type="button"
                    class="rounded-md p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                    aria-label="Tutup notifikasi"
                    @click="dismiss(toast.id)"
                >
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                    </svg>
                </button>
            </div>
        </TransitionGroup>
    </div>
</template>
