<script setup>
import { computed } from 'vue';

const props = defineProps({
    seatMap: {
        type: Object,
        required: true,
    },
});

const totalSeats = computed(() =>
    (props.seatMap?.rows || []).reduce(
        (sum, row) => sum + (row.seats || []).filter((s) => s !== null).length,
        0,
    ),
);
</script>

<template>
    <div class="mx-auto max-w-sm rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
        <div class="mb-5 flex items-center justify-between border-b border-slate-100 pb-3">
            <div class="flex items-center gap-2">
                <span class="rounded-md bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                    Front / Door
                </span>
                <span class="text-xs font-medium text-slate-500 tabular-nums">
                    Total: <strong class="text-slate-900">{{ totalSeats }}</strong>
                </span>
            </div>

            <svg
                class="h-7 w-7 text-slate-500"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-label="Driver"
            >
                <circle cx="12" cy="12" r="9" />
                <circle cx="12" cy="12" r="2.2" />
                <path d="M12 3v6.8" />
                <path d="M4.6 15.5l5.4-2.5" />
                <path d="M19.4 15.5l-5.4-2.5" />
            </svg>
        </div>

        <div class="space-y-3">
            <div
                v-for="row in seatMap.rows"
                :key="row.row"
                class="flex items-center justify-center gap-2.5"
            >
                <template v-for="(code, idx) in row.seats" :key="`${row.row}-${idx}`">
                    <div v-if="code === null" class="w-6 shrink-0 sm:w-8" />
                    <div
                        v-else
                        class="flex flex-col items-center justify-center p-1 select-none"
                    >
                        <svg class="h-8 w-8 sm:h-9 sm:w-9" viewBox="0 0 36 34" fill="none">
                            <rect
                                x="6"
                                y="3"
                                width="24"
                                height="23"
                                rx="4"
                                fill="#FFFFFF"
                                stroke="#334155"
                                stroke-width="1.6"
                            />
                            <rect
                                x="2.5"
                                y="13"
                                width="4.5"
                                height="14"
                                rx="2"
                                fill="#FFFFFF"
                                stroke="#334155"
                                stroke-width="1.5"
                            />
                            <rect
                                x="29"
                                y="13"
                                width="4.5"
                                height="14"
                                rx="2"
                                fill="#FFFFFF"
                                stroke="#334155"
                                stroke-width="1.5"
                            />
                            <path
                                d="M6.5 26.5H29.5"
                                stroke="#334155"
                                stroke-width="1.8"
                                stroke-linecap="round"
                            />
                        </svg>
                        <span class="mt-0.5 text-[11px] font-medium leading-none text-slate-700 tabular-nums">
                            {{ code }}
                        </span>
                    </div>
                </template>
            </div>
        </div>
    </div>
</template>
