<script setup>
import { computed } from 'vue';

const props = defineProps({
    seatMap: {
        type: Object,
        required: true,
    },
    seats: {
        type: Array,
        required: true,
    },
    selected: {
        type: Array,
        default: () => [],
    },
    busType: {
        type: String,
        default: '',
    },
    maxSelect: {
        type: Number,
        default: 4,
    },
});

const emit = defineEmits(['toggle']);

const seatByCode = computed(() =>
    Object.fromEntries(props.seats.map((s) => [s.seat_number, s])),
);

const availableCount = computed(() =>
    props.seats.filter((s) => s.status === 'available').length,
);

const busTypeLabel = computed(() => {
    const map = {
        ac: 'AC',
        non_ac: 'Non AC',
        sleeper: 'Sleeper',
        double_decker: 'Double Decker',
    };
    return map[props.busType] || props.busType?.toUpperCase() || '';
});

const getSeatStatus = (code) => {
    if (props.selected.includes(code)) return 'selected';
    return seatByCode.value[code]?.status || 'booked';
};

const seatStyle = (code) => {
    const status = getSeatStatus(code);
    if (status === 'selected') {
        return {
            fill: '#FDA4AF',
            arm: '#FB7185',
            stroke: '#BE123C',
            text: 'text-[#BE123C] font-semibold',
        };
    }
    if (status === 'available') {
        return {
            fill: '#FFFFFF',
            arm: '#FFFFFF',
            stroke: '#334155',
            text: 'text-slate-700 font-medium',
        };
    }
    if (status === 'locked') {
        return {
            fill: '#FEF3C7',
            arm: '#FDE68A',
            stroke: '#D97706',
            text: 'text-amber-700 font-medium',
        };
    }
    return {
        fill: '#CBD5E1',
        arm: '#CBD5E1',
        stroke: '#94A3B8',
        text: 'text-slate-400 font-normal',
    };
};

const handleSeatClick = (code) => {
    const status = getSeatStatus(code);
    if (status !== 'available' && status !== 'selected') return;
    if (status === 'available' && props.selected.length >= props.maxSelect) return;
    emit('toggle', code);
};
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-center gap-4 text-xs text-slate-600">
            <span class="inline-flex items-center gap-1.5">
                <span class="h-3.5 w-3.5 rounded border border-slate-700 bg-white" />
                Available
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="h-3.5 w-3.5 rounded border border-[#BE123C] bg-[#FDA4AF]" />
                Selected
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="h-3.5 w-3.5 rounded border border-amber-500 bg-amber-100" />
                Held
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="h-3.5 w-3.5 rounded border border-slate-400 bg-slate-300" />
                Sold
            </span>
        </div>

        <div class="mx-auto max-w-sm rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
            <div class="mb-5 flex items-center justify-between border-b border-slate-100 pb-3">
                <div class="flex items-center gap-2.5">
                    <span
                        v-if="busTypeLabel"
                        class="rounded-md bg-slate-500 px-2.5 py-1 text-xs font-semibold text-white"
                    >
                        {{ busTypeLabel }}
                    </span>
                    <span class="text-xs font-medium text-slate-600">
                        Seats Left: <strong class="text-[#BE123C] tabular-nums">{{ availableCount }}</strong>
                    </span>
                </div>

                <!-- Steering Wheel -->
                <svg class="h-7 w-7 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-label="Driver">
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
                        <div v-if="code === null" class="w-6 sm:w-8 shrink-0" />
                        <button
                            v-else
                            type="button"
                            :disabled="getSeatStatus(code) !== 'available' && getSeatStatus(code) !== 'selected'"
                            @click="handleSeatClick(code)"
                            :class="[
                                'group flex flex-col items-center justify-center p-1 rounded-lg transition-transform select-none focus:outline-none',
                                getSeatStatus(code) === 'available' || getSeatStatus(code) === 'selected'
                                    ? 'cursor-pointer hover:scale-105'
                                    : 'cursor-not-allowed',
                            ]"
                        >
                            <svg class="h-8 w-8 sm:h-9 sm:w-9" viewBox="0 0 36 34" fill="none">
                                <rect
                                    x="6"
                                    y="3"
                                    width="24"
                                    height="23"
                                    rx="4"
                                    :fill="seatStyle(code).fill"
                                    :stroke="seatStyle(code).stroke"
                                    stroke-width="1.6"
                                />
                                <rect
                                    x="2.5"
                                    y="13"
                                    width="4.5"
                                    height="14"
                                    rx="2"
                                    :fill="seatStyle(code).arm"
                                    :stroke="seatStyle(code).stroke"
                                    stroke-width="1.5"
                                />
                                <rect
                                    x="29"
                                    y="13"
                                    width="4.5"
                                    height="14"
                                    rx="2"
                                    :fill="seatStyle(code).arm"
                                    :stroke="seatStyle(code).stroke"
                                    stroke-width="1.5"
                                />
                                <path
                                    d="M6.5 26.5H29.5"
                                    :stroke="seatStyle(code).stroke"
                                    stroke-width="1.8"
                                    stroke-linecap="round"
                                />
                            </svg>
                            <span :class="['mt-0.5 text-[11px] leading-none tabular-nums', seatStyle(code).text]">
                                {{ code }}
                            </span>
                        </button>
                    </template>
                </div>
            </div>
        </div>
    </div>
</template>
