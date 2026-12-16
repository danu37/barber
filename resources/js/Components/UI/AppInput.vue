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
    type: {
        type: String,
        default: 'text',
    },
    placeholder: {
        type: String,
        default: '',
    },
    error: {
        type: String,
        default: '',
    },
    hint: {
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
    variant: {
        type: String,
        default: 'default', // default | boxed (customer card-input style from mockup)
    },
    autocomplete: {
        type: String,
        default: 'off',
    },
});

defineEmits(['update:modelValue']);

const generatedId = useId();
const inputId = props.id || `input-${generatedId}`;
</script>

<template>
    <div>
        <!-- Boxed Customer Card Style matching BarberQueue mockup -->
        <label
            v-if="variant === 'boxed'"
            :for="inputId"
            class="flex items-center gap-3.5 rounded-2xl border bg-white px-4 py-3 transition-all focus-within:ring-2"
            :class="[
                error
                    ? 'border-rose-400 focus-within:border-rose-500 focus-within:ring-rose-500/20'
                    : 'border-slate-200 hover:border-slate-300 focus-within:border-forest-700 focus-within:ring-forest-700/15',
                disabled ? 'bg-slate-50 opacity-70' : '',
            ]"
        >
            <span
                v-if="$slots.icon"
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-700"
            >
                <slot name="icon" />
            </span>

            <span class="min-w-0 flex-1">
                <span v-if="label" class="block text-xs font-medium text-slate-500">
                    {{ label }}
                    <span v-if="required" class="text-rose-500">*</span>
                </span>
                <input
                    :id="inputId"
                    :type="type"
                    :value="modelValue"
                    :placeholder="placeholder"
                    :required="required"
                    :disabled="disabled"
                    :autocomplete="autocomplete"
                    class="mt-0.5 block w-full border-0 bg-transparent p-0 text-sm font-medium text-slate-900 placeholder:text-slate-400 focus:ring-0 focus:outline-none"
                    @input="$emit('update:modelValue', $event.target.value)"
                />
            </span>
        </label>

        <!-- Standard Clean Input Style -->
        <div v-else>
            <label
                v-if="label"
                :for="inputId"
                class="mb-1.5 block text-sm font-medium text-slate-700"
            >
                {{ label }}
                <span v-if="required" class="text-rose-500">*</span>
            </label>

            <div class="relative">
                <span
                    v-if="$slots.icon"
                    class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400"
                >
                    <slot name="icon" />
                </span>

                <input
                    :id="inputId"
                    :type="type"
                    :value="modelValue"
                    :placeholder="placeholder"
                    :required="required"
                    :disabled="disabled"
                    :autocomplete="autocomplete"
                    class="block w-full rounded-xl border bg-white py-2.5 text-sm text-slate-900 placeholder:text-slate-400 transition-colors focus:outline-none focus:ring-2 disabled:cursor-not-allowed disabled:bg-slate-50"
                    :class="[
                        $slots.icon ? 'pl-10 pr-3.5' : 'px-3.5',
                        error
                            ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20'
                            : 'border-slate-200 focus:border-forest-700 focus:ring-forest-700/15',
                    ]"
                    @input="$emit('update:modelValue', $event.target.value)"
                />
            </div>
        </div>

        <p v-if="error" class="mt-1.5 text-xs font-medium text-rose-600">
            {{ error }}
        </p>
        <p v-else-if="hint" class="mt-1.5 text-xs text-slate-500">
            {{ hint }}
        </p>
    </div>
</template>
