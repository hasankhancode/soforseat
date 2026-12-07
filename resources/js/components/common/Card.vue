<script setup>
defineProps({
    title: {
        type: String,
        default: '',
    },
    subtitle: {
        type: String,
        default: '',
    },
    padded: {
        type: Boolean,
        default: true,
    },
});
</script>

<template>
    <div class="rounded-xl border border-slate-200 bg-white">
        <div
            v-if="title || subtitle || $slots.header || $slots.actions"
            class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4"
        >
            <slot name="header">
                <div>
                    <h3 v-if="title" class="text-base font-semibold text-slate-900">{{ title }}</h3>
                    <p v-if="subtitle" class="text-sm text-slate-500 mt-0.5">{{ subtitle }}</p>
                </div>
            </slot>

            <div v-if="$slots.actions" class="flex items-center gap-2">
                <slot name="actions" />
            </div>
        </div>

        <div :class="padded ? 'p-5' : ''">
            <slot />
        </div>

        <div v-if="$slots.footer" class="border-t border-slate-200 bg-slate-50/60 px-5 py-3.5 rounded-b-xl">
            <slot name="footer" />
        </div>
    </div>
</template>
