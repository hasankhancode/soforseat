<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Calendar, ChevronDown, ChevronLeft, ChevronRight, X } from '@lucide/vue';

const props = defineProps({
    modelValue: {
        type: String,
        default: '',
    },
    min: {
        type: String,
        default: '',
    },
    placeholder: {
        type: String,
        default: 'Select date',
    },
    bare: {
        type: Boolean,
        default: false,
    },
    clearable: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update:modelValue']);

const open = ref(false);
const rootRef = ref(null);

const localIso = (d) => {
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
};

const todayIso = localIso(new Date());
const minDateIso = computed(() => props.min || todayIso);

const parseIso = (iso) => {
    const [y, m, d] = (iso || todayIso).split('-').map(Number);
    return new Date(y, (m || 1) - 1, d || 1);
};

const viewYear = ref(parseIso(props.modelValue || todayIso).getFullYear());
const viewMonth = ref(parseIso(props.modelValue || todayIso).getMonth());

watch(
    () => props.modelValue,
    (val) => {
        if (val) {
            const d = parseIso(val);
            viewYear.value = d.getFullYear();
            viewMonth.value = d.getMonth();
        }
    },
);

const displayLabel = computed(() => {
    if (!props.modelValue) return props.placeholder;
    const d = parseIso(props.modelValue);
    return d.toLocaleDateString('en-GB', {
        weekday: 'short',
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
});

const monthTitle = computed(() => {
    const d = new Date(viewYear.value, viewMonth.value, 1);
    return d.toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
});

const canGoPrevMonth = computed(() => {
    const minD = parseIso(minDateIso.value);
    return (
        viewYear.value > minD.getFullYear() ||
        (viewYear.value === minD.getFullYear() && viewMonth.value > minD.getMonth())
    );
});

const prevMonth = () => {
    if (!canGoPrevMonth.value) return;
    if (viewMonth.value === 0) {
        viewMonth.value = 11;
        viewYear.value -= 1;
    } else {
        viewMonth.value -= 1;
    }
};

const nextMonth = () => {
    if (viewMonth.value === 11) {
        viewMonth.value = 0;
        viewYear.value += 1;
    } else {
        viewMonth.value += 1;
    }
};

const calendarDays = computed(() => {
    const firstDayOfMonth = new Date(viewYear.value, viewMonth.value, 1);
    const startWeekday = firstDayOfMonth.getDay();
    const daysInMonth = new Date(viewYear.value, viewMonth.value + 1, 0).getDate();

    const cells = [];
    for (let i = 0; i < startWeekday; i++) {
        cells.push(null);
    }

    for (let day = 1; day <= daysInMonth; day++) {
        const d = new Date(viewYear.value, viewMonth.value, day);
        const iso = localIso(d);
        cells.push({
            day,
            iso,
            disabled: iso < minDateIso.value,
            isToday: iso === todayIso,
            isSelected: iso === props.modelValue,
        });
    }

    return cells;
});

const quickOptions = computed(() => {
    const base = new Date();
    const tomorrow = new Date(base);
    tomorrow.setDate(base.getDate() + 1);
    const plus3 = new Date(base);
    plus3.setDate(base.getDate() + 3);

    return [
        { label: 'Today', iso: localIso(base) },
        { label: 'Tomorrow', iso: localIso(tomorrow) },
        { label: '+3 Days', iso: localIso(plus3) },
    ];
});

const selectDate = (iso) => {
    if (iso < minDateIso.value) return;
    emit('update:modelValue', iso);
    open.value = false;
};

const clearDate = () => {
    emit('update:modelValue', '');
    open.value = false;
};

const handleOutsideClick = (e) => {
    if (open.value && rootRef.value && !rootRef.value.contains(e.target)) {
        open.value = false;
    }
};

const handleKeydown = (e) => {
    if (e.key === 'Escape' && open.value) {
        open.value = false;
    }
};

onMounted(() => {
    document.addEventListener('mousedown', handleOutsideClick);
    window.addEventListener('keydown', handleKeydown);
});

onUnmounted(() => {
    document.removeEventListener('mousedown', handleOutsideClick);
    window.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <div ref="rootRef" class="relative w-full">
        <button
            type="button"
            @click="open = !open"
            :class="[
                'flex w-full items-center justify-between gap-2 text-left cursor-pointer focus:outline-none',
                bare
                    ? 'bg-transparent text-sm font-semibold text-slate-900'
                    : 'h-[38px] rounded-lg border border-slate-300 bg-white px-3 text-sm font-medium text-slate-900 hover:border-slate-400',
            ]"
        >
            <span class="flex min-w-0 items-center gap-2">
                <Calendar v-if="!bare" class="h-4 w-4 shrink-0 text-slate-400" />
                <span :class="['truncate tabular-nums', !modelValue ? 'text-slate-400 font-normal' : '']">
                    {{ displayLabel }}
                </span>
            </span>
            <span class="flex shrink-0 items-center gap-1">
                <span
                    v-if="clearable && modelValue"
                    role="button"
                    tabindex="0"
                    @click.stop="clearDate"
                    @keydown.enter.stop="clearDate"
                    aria-label="Clear date"
                    class="rounded p-0.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                >
                    <X class="h-3.5 w-3.5" />
                </span>
                <ChevronDown
                    :class="[
                        'h-4 w-4 shrink-0 text-slate-400 transition-transform duration-150',
                        open ? 'rotate-180 text-[#BE123C]' : '',
                    ]"
                />
            </span>
        </button>

        <div
            v-if="open"
            :class="[
                'absolute top-full z-50 mt-2 w-72 rounded-2xl border border-slate-200 bg-white p-3.5 shadow-xl sm:w-80',
                bare ? 'right-0 mt-3' : 'left-0',
            ]"
        >
            <div class="mb-3 flex items-center gap-1.5">
                <button
                    v-for="opt in quickOptions"
                    :key="opt.label"
                    type="button"
                    @click="selectDate(opt.iso)"
                    :class="[
                        'flex-1 rounded-lg border px-2 py-1.5 text-[11px] font-semibold transition-colors cursor-pointer',
                        modelValue === opt.iso
                            ? 'border-[#BE123C] bg-[#BE123C] text-white'
                            : 'border-slate-200 bg-slate-50 text-slate-700 hover:border-[#BE123C]/50 hover:text-[#BE123C]',
                    ]"
                >
                    {{ opt.label }}
                </button>
            </div>

            <div class="mb-2.5 flex items-center justify-between">
                <button
                    type="button"
                    :disabled="!canGoPrevMonth"
                    @click="prevMonth"
                    aria-label="Previous month"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:border-[#BE123C] hover:text-[#BE123C] disabled:opacity-35 disabled:pointer-events-none cursor-pointer"
                >
                    <ChevronLeft class="h-4 w-4" />
                </button>

                <span class="text-sm font-bold text-slate-900">{{ monthTitle }}</span>

                <button
                    type="button"
                    @click="nextMonth"
                    aria-label="Next month"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:border-[#BE123C] hover:text-[#BE123C] cursor-pointer"
                >
                    <ChevronRight class="h-4 w-4" />
                </button>
            </div>

            <div class="grid grid-cols-7 gap-1 text-center text-[11px] font-semibold text-slate-400">
                <span>Su</span>
                <span>Mo</span>
                <span>Tu</span>
                <span>We</span>
                <span>Th</span>
                <span>Fr</span>
                <span>Sa</span>
            </div>

            <div class="mt-1.5 grid grid-cols-7 gap-1">
                <template v-for="(cell, idx) in calendarDays" :key="idx">
                    <span v-if="!cell" class="h-9" />
                    <button
                        v-else
                        type="button"
                        :disabled="cell.disabled"
                        @click="selectDate(cell.iso)"
                        :class="[
                            'relative flex h-9 items-center justify-center rounded-lg text-xs font-semibold transition-colors tabular-nums',
                            cell.disabled
                                ? 'text-slate-300 cursor-not-allowed'
                                : cell.isSelected
                                  ? 'bg-[#BE123C] text-white cursor-pointer'
                                  : cell.isToday
                                    ? 'border border-[#BE123C]/50 bg-rose-50/70 text-[#BE123C] hover:bg-[#BE123C] hover:text-white cursor-pointer'
                                    : 'text-slate-700 hover:bg-rose-50 hover:text-[#BE123C] cursor-pointer',
                        ]"
                    >
                        {{ cell.day }}
                    </button>
                </template>
            </div>
        </div>
    </div>
</template>
