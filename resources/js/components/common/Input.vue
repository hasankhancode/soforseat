<script setup>
import { computed, useId } from 'vue';

const props = defineProps({
    modelValue: {
        type: [String, Number],
        default: '',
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
    readonly: {
        type: Boolean,
        default: false,
    },
    autocomplete: {
        type: String,
        default: undefined,
    },
    inputmode: {
        type: String,
        default: undefined,
    },
});

const emit = defineEmits(['update:modelValue']);

const id = useId();

const inputClasses = computed(() => [
    'w-full min-h-[42px] rounded-lg border bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400',
    'transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-offset-0',
    'disabled:bg-slate-50 disabled:text-slate-500 disabled:cursor-not-allowed',
    props.error
        ? 'border-red-500 focus:border-red-500 focus:ring-red-500/20'
        : 'border-slate-300 focus:border-[#BE123C] focus:ring-[#BE123C]/20',
]);
</script>

<template>
    <div class="space-y-1.5">
        <label v-if="label" :for="id" class="block text-sm font-medium text-slate-700">
            {{ label }}
            <span v-if="required" class="text-red-600 ml-0.5">*</span>
        </label>

        <div class="relative flex items-center">
            <div v-if="$slots.prefix" class="absolute left-3 flex items-center text-slate-500 text-sm pointer-events-none">
                <slot name="prefix" />
            </div>

            <input
                :id="id"
                :type="type"
                :value="modelValue ?? ''"
                :placeholder="placeholder"
                :required="required"
                :disabled="disabled"
                :readonly="readonly"
                :autocomplete="autocomplete"
                :inputmode="inputmode"
                :class="[
                    inputClasses,
                    $slots.prefix ? 'pl-11' : '',
                    $slots.suffix ? 'pr-10' : '',
                ]"
                @input="emit('update:modelValue', $event.target.value)"
            />

            <div v-if="$slots.suffix" class="absolute right-3 flex items-center text-slate-500 text-sm">
                <slot name="suffix" />
            </div>
        </div>

        <p v-if="error" class="text-xs text-red-600">{{ error }}</p>
        <p v-else-if="hint" class="text-xs text-slate-500">{{ hint }}</p>
    </div>
</template>
