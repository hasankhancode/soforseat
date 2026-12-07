<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    paginator: {
        type: Object,
        required: true,
    },
});
</script>

<template>
    <div
        v-if="paginator && paginator.last_page > 1"
        class="flex flex-col items-center justify-between gap-3 border-t border-slate-200 pt-4 sm:flex-row"
    >
        <p class="text-xs text-slate-500 tabular-nums">
            Showing
            <span class="font-semibold text-slate-800">{{ paginator.from ?? 0 }}</span>
            to
            <span class="font-semibold text-slate-800">{{ paginator.to ?? 0 }}</span>
            of
            <span class="font-semibold text-slate-800">{{ paginator.total ?? 0 }}</span>
            results
        </p>

        <nav class="flex flex-wrap items-center gap-1" aria-label="Pagination">
            <template v-for="(link, idx) in paginator.links || []" :key="`${idx}-${link.label}`">
                <span
                    v-if="!link.url"
                    class="inline-flex h-8 min-w-8 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 px-2.5 text-xs font-medium text-slate-400 tabular-nums"
                    v-html="link.label"
                />
                <Link
                    v-else
                    :href="link.url"
                    preserve-scroll
                    preserve-state
                    :class="[
                        'inline-flex h-8 min-w-8 items-center justify-center rounded-lg border px-2.5 text-xs font-semibold transition-colors tabular-nums',
                        link.active
                            ? 'border-[#BE123C] bg-[#BE123C] text-white'
                            : 'border-slate-200 bg-white text-slate-700 hover:border-[#BE123C] hover:text-[#BE123C]',
                    ]"
                    v-html="link.label"
                />
            </template>
        </nav>
    </div>
</template>
