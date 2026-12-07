<script setup>
const props = defineProps({
    variant: {
        type: String,
        default: 'neutral',
    },
});

const variantClasses = {
    neutral: 'bg-slate-100 text-slate-700 border-slate-200',
    success: 'bg-emerald-50 text-emerald-800 border-emerald-200',
    warning: 'bg-amber-50 text-amber-800 border-amber-200',
    danger: 'bg-red-50 text-red-700 border-red-200',
    info: 'bg-sky-50 text-sky-800 border-sky-200',
};
</script>

<template>
    <span
        :class="[
            'inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-medium whitespace-nowrap',
            variantClasses[props.variant] || variantClasses.neutral,
        ]"
    >
        <slot />
    </span>
</template>
