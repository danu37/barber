<script setup>
import { useId } from 'vue';

const props = defineProps({
    modelValue: {
        type: [String, Number],
        default: '',
    },
    id: {
        type: String,
        default: null,
    },
    label: {
        type: String,
        default: '',
    },
    options: {
        type: Array,
        default: () => [], // [{ value: '', label: '' }]
    },
    placeholder: {
        type: String,
        default: '',
    },
    error: {
        type: String,
        default: '',
    },
    required: {
        type: Boolean,
        default: false,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
});

defineEmits(['update:modelValue']);

const generatedId = useId();
const selectId = props.id || `select-${generatedId}`;
</script>

<template>
    <div>
        <label
            v-if="label"
            :for="selectId"
            class="mb-1.5 block text-sm font-medium text-slate-700"
        >
            {{ label }}
            <span v-if="required" class="text-rose-500">*</span>
        </label>

        <div class="relative">
            <select
                :id="selectId"
                :value="modelValue"
                :required="required"
                :disabled="disabled"
                class="block w-full appearance-none rounded-xl border bg-white py-2.5 pr-9 pl-3.5 text-sm text-slate-900 transition-colors focus:outline-none focus:ring-2 disabled:cursor-not-allowed disabled:bg-slate-50"
                :class="[
                    error
                        ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20'
                        : 'border-slate-200 focus:border-forest-700 focus:ring-forest-700/15',
                ]"
                @change="$emit('update:modelValue', $event.target.value)"
            >
                <option v-if="placeholder" value="">{{ placeholder }}</option>
                <option
                    v-for="opt in options"
                    :key="opt.value"
                    :value="opt.value"
                >
                    {{ opt.label }}
                </option>
            </select>

            <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                </svg>
            </span>
        </div>

        <p v-if="error" class="mt-1.5 text-xs font-medium text-rose-600">
            {{ error }}
        </p>
    </div>
</template>
