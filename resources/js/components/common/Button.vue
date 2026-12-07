<script setup>
import { computed } from 'vue';
import { Loader2 } from '@lucide/vue';

const props = defineProps({
    variant: {
        type: String,
        default: 'primary',
    },
    size: {
        type: String,
        default: 'md',
    },
    type: {
        type: String,
        default: 'button',
    },
    loading: {
        type: Boolean,
        default: false,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    fullWidth: {
        type: Boolean,
        default: false,
    },
});

const variantClasses = {
    primary: 'bg-[#BE123C] text-white hover:bg-[#9F1239] border border-transparent focus-visible:ring-[#BE123C]',
    secondary: 'bg-slate-100 text-slate-900 hover:bg-slate-200 border border-transparent focus-visible:ring-slate-400',
    outline: 'bg-white text-slate-800 hover:bg-slate-50 border border-slate-300 focus-visible:ring-[#BE123C]',
    ghost: 'bg-transparent text-slate-700 hover:bg-slate-100 border border-transparent focus-visible:ring-slate-400',
    danger: 'bg-red-600 text-white hover:bg-red-700 border border-transparent focus-visible:ring-red-600',
};

const sizeClasses = {
    sm: 'h-9 px-3 text-xs rounded-md gap-1.5',
    md: 'min-h-[42px] px-4 py-2 text-sm rounded-lg gap-2',
    lg: 'min-h-[48px] px-5 py-2.5 text-base rounded-lg gap-2',
};

const classes = computed(() => [
    'inline-flex items-center justify-center font-medium transition-colors duration-150',
    'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2',
    'disabled:opacity-50 disabled:pointer-events-none cursor-pointer select-none',
    variantClasses[props.variant] || variantClasses.primary,
    sizeClasses[props.size] || sizeClasses.md,
    props.fullWidth ? 'w-full' : '',
]);
</script>

<template>
    <button :type="type" :disabled="disabled || loading" :class="classes">
        <Loader2 v-if="loading" class="h-4 w-4 animate-spin shrink-0" />
        <slot />
    </button>
</template>
