<script setup>
import { AlertCircle, CheckCircle2, Info, AlertTriangle } from '@lucide/vue';

const props = defineProps({
    variant: {
        type: String,
        default: 'info',
    },
    title: {
        type: String,
        default: '',
    },
    message: {
        type: String,
        required: true,
    },
});

const styles = {
    info: { box: 'border-sky-200 bg-sky-50 text-sky-900', icon: Info },
    success: { box: 'border-emerald-200 bg-emerald-50 text-emerald-900', icon: CheckCircle2 },
    warning: { box: 'border-amber-200 bg-amber-50 text-amber-900', icon: AlertTriangle },
    danger: { box: 'border-red-200 bg-red-50 text-red-900', icon: AlertCircle },
};

const currentStyle = () => styles[props.variant] || styles.info;
</script>

<template>
    <div :class="['flex items-start gap-3 rounded-lg border px-4 py-3 text-sm', currentStyle().box]">
        <component :is="currentStyle().icon" class="h-4 w-4 mt-0.5 shrink-0" />
        <div class="space-y-0.5">
            <p v-if="title" class="font-medium">{{ title }}</p>
            <p class="opacity-90">{{ message }}</p>
        </div>
    </div>
</template>
