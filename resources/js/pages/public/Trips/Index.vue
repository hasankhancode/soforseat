<script setup>
import { computed, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import {
    ArrowUpDown,
    Bus,
    ChevronDown,
    ChevronsLeft,
    ChevronsRight,
    Clock,
    MapPin,
    Moon,
    SlidersHorizontal,
    Snowflake,
    Sun,
    Sunrise,
    Sunset,
    Wind,
} from '@lucide/vue';
import { Badge, Button, EmptyState } from '@/components/common';
import SeatSelectionModal from '@/components/domain/SeatSelectionModal.vue';
import TripSearchForm from '@/components/domain/TripSearchForm.vue';

const props = defineProps({
    trips: {
        type: Array,
        required: true,
    },
    locations: {
        type: Array,
        required: true,
    },
    operators: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        required: true,
    },
});

const acCategoryFilter = ref('');
const selectedBusTypes = ref(props.filters.bus_type ? [props.filters.bus_type] : []);
const selectedTimeSlots = ref([]);
const selectedOperatorIds = ref(props.filters.operator_id ? [Number(props.filters.operator_id)] : []);
const availableOnly = ref(false);
const sortBy = ref('time');
const sortDir = ref('asc');
const expandedStopsTripId = ref(null);
const mobileFiltersOpen = ref(false);
const activeSeatModalTrip = ref(null);

const openFilterSections = ref({
    ac: true,
    busType: true,
    time: true,
    operators: true,
});

const busTypeLabel = {
    ac: 'AC',
    non_ac: 'Non-AC',
    sleeper: 'Sleeper',
    double_decker: 'Double Decker',
};

const busTypeOptions = [
    { label: 'AC', value: 'ac' },
    { label: 'Non-AC', value: 'non_ac' },
    { label: 'Sleeper', value: 'sleeper' },
    { label: 'Double Decker', value: 'double_decker' },
];

const timeSlots = [
    { id: 'early', label: 'Early Morning', range: '4AM – 8AM', start: 4, end: 8, icon: Sunrise },
    { id: 'morning', label: 'Morning', range: '8AM – 12PM', start: 8, end: 12, icon: Sun },
    { id: 'afternoon', label: 'Afternoon', range: '12PM – 4PM', start: 12, end: 16, icon: Sun },
    { id: 'evening', label: 'Evening', range: '4PM – 8PM', start: 16, end: 20, icon: Sunset },
    { id: 'night', label: 'Night', range: '8PM – 4AM', start: 20, end: 28, icon: Moon },
];

const todayIso = computed(() => {
    const now = new Date();
    const y = now.getFullYear();
    const m = String(now.getMonth() + 1).padStart(2, '0');
    const d = String(now.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
});

const dateWindowOffset = ref(0);

const dateStrip = computed(() => {
    const base = new Date(`${props.filters.date || todayIso.value}T00:00:00`);
    const today = new Date(`${todayIso.value}T00:00:00`);

    const start = new Date(base);
    start.setDate(start.getDate() - 2 + dateWindowOffset.value);
    if (start < today) {
        start.setTime(today.getTime());
    }

    const days = [];
    for (let i = 0; i < 14; i++) {
        const d = new Date(start);
        d.setDate(start.getDate() + i);
        const y = d.getFullYear();
        const m = String(d.getMonth() + 1).padStart(2, '0');
        const dayNum = String(d.getDate()).padStart(2, '0');
        const iso = `${y}-${m}-${dayNum}`;
        days.push({
            iso,
            weekday: d.toLocaleDateString('en-US', { weekday: 'short' }).toUpperCase(),
            day: dayNum,
            month: d.toLocaleDateString('en-US', { month: 'short' }).toUpperCase(),
        });
    }
    return days;
});

const selectDate = (isoDate) => {
    dateWindowOffset.value = 0;
    router.get(
        '/trips/search',
        {
            from: props.filters.from,
            to: props.filters.to,
            date: isoDate,
        },
        { preserveState: false },
    );
};

const shiftDateStrip = (delta) => {
    const nextOffset = dateWindowOffset.value + delta;
    const base = new Date(`${props.filters.date || todayIso.value}T00:00:00`);
    const today = new Date(`${todayIso.value}T00:00:00`);
    const candidate = new Date(base);
    candidate.setDate(candidate.getDate() - 2 + nextOffset);
    if (delta < 0 && candidate < today) {
        dateWindowOffset.value = Math.ceil((today - base) / 86400000) + 2;
        return;
    }
    dateWindowOffset.value = nextOffset;
};

const availableOperators = computed(() => {
    const map = new Map();
    for (const trip of props.trips) {
        if (trip.operator) {
            map.set(trip.operator.id, trip.operator.name);
        }
    }
    if (map.size > 0) {
        return Array.from(map.entries()).map(([id, name]) => ({ id, name }));
    }
    return props.operators;
});

const toggleArrayItem = (arrRef, value) => {
    const idx = arrRef.value.indexOf(value);
    if (idx === -1) {
        arrRef.value.push(value);
    } else {
        arrRef.value.splice(idx, 1);
    }
};

const hasActiveFilters = computed(() => {
    return (
        acCategoryFilter.value !== '' ||
        selectedBusTypes.value.length > 0 ||
        selectedTimeSlots.value.length > 0 ||
        selectedOperatorIds.value.length > 0 ||
        availableOnly.value
    );
});

const clearAllFilters = () => {
    acCategoryFilter.value = '';
    selectedBusTypes.value = [];
    selectedTimeSlots.value = [];
    selectedOperatorIds.value = [];
    availableOnly.value = false;
};

const toggleSort = (field) => {
    if (sortBy.value === field) {
        sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc';
    } else {
        sortBy.value = field;
        sortDir.value = field === 'seats' ? 'desc' : 'asc';
    }
};

const matchesTimeSlot = (departureAt) => {
    if (selectedTimeSlots.value.length === 0) return true;
    const hour = new Date(departureAt).getHours();
    const normalizedHour = hour < 4 ? hour + 24 : hour;
    return selectedTimeSlots.value.some((slotId) => {
        const slot = timeSlots.find((s) => s.id === slotId);
        return slot && normalizedHour >= slot.start && normalizedHour < slot.end;
    });
};

const filteredTrips = computed(() => {
    const list = props.trips.filter((trip) => {
        const type = trip.bus?.bus_type || '';
        if (acCategoryFilter.value === 'ac' && type === 'non_ac') return false;
        if (acCategoryFilter.value === 'non_ac' && type !== 'non_ac') return false;
        if (selectedBusTypes.value.length > 0 && !selectedBusTypes.value.includes(type)) return false;
        if (!matchesTimeSlot(trip.departure_at)) return false;
        if (selectedOperatorIds.value.length > 0 && !selectedOperatorIds.value.includes(trip.operator?.id)) return false;
        if (availableOnly.value && (trip.available_seats_count ?? 0) <= 0) return false;
        return true;
    });

    return [...list].sort((a, b) => {
        let diff = 0;
        if (sortBy.value === 'price') {
            diff = Number(a.base_fare) - Number(b.base_fare);
        } else if (sortBy.value === 'seats') {
            diff = Number(a.available_seats_count ?? 0) - Number(b.available_seats_count ?? 0);
        } else {
            diff = new Date(a.departure_at).getTime() - new Date(b.departure_at).getTime();
        }
        return sortDir.value === 'asc' ? diff : -diff;
    });
});

const fromLocationName = computed(() => {
    const loc = props.locations.find((l) => Number(l.id) === Number(props.filters.from));
    return loc?.name || 'Origin';
});

const toLocationName = computed(() => {
    const loc = props.locations.find((l) => Number(l.id) === Number(props.filters.to));
    return loc?.name || 'Destination';
});

const formatTime = (val) => {
    if (!val) return '—';
    return new Date(val).toLocaleTimeString('en-BD', {
        hour: '2-digit',
        minute: '2-digit',
    });
};

const formatDuration = (trip) => {
    const mins =
        trip.route?.estimated_duration_minutes ??
        Math.max(0, Math.round((new Date(trip.arrival_at) - new Date(trip.departure_at)) / 60000));
    const h = Math.floor(mins / 60);
    const m = mins % 60;
    return m > 0 ? `${h}h ${m}m` : `${h}h`;
};

const getStopsByType = (trip, type) => {
    return (trip.stops || [])
        .filter((s) => s.type === type)
        .sort((a, b) => a.sort_order - b.sort_order);
};

const primaryCounterName = (trip, type, fallback) => {
    const stops = getStopsByType(trip, type);
    return stops[0]?.counter?.name || fallback;
};
</script>

<template>
    <Head title="Available Buses" />

    <section class="relative bg-[#070D19] pt-20 pb-6 sm:pt-24 sm:pb-8">
        <div class="pointer-events-none absolute inset-0 overflow-hidden">
            <img
                src="/images/search-banner.svg"
                alt="SoforSeat highway coach illustration"
                class="h-full w-full object-cover opacity-95"
            />
            <div class="absolute inset-0 bg-gradient-to-b from-slate-950/20 via-transparent to-slate-950/35" />
        </div>

        <div class="relative z-20 mx-auto max-w-6xl px-4 sm:px-6">
            <div class="rounded-2xl border border-slate-200/90 bg-white p-4 sm:p-5">
                <TripSearchForm
                    :locations="locations"
                    :initial-from="filters.from"
                    :initial-to="filters.to"
                    :initial-date="filters.date"
                />
            </div>
        </div>
    </section>

    <section class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl items-center gap-2 px-4 py-3 sm:px-6">
            <button
                type="button"
                @click="shiftDateStrip(-7)"
                aria-label="Previous week"
                class="inline-flex h-12 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:border-[#BE123C] hover:text-[#BE123C] cursor-pointer transition-colors"
            >
                <ChevronsLeft class="h-4 w-4" />
            </button>

            <div class="grid flex-1 grid-cols-7 gap-1.5 md:grid-cols-14">
                <button
                    v-for="(day, index) in dateStrip"
                    :key="day.iso"
                    type="button"
                    @click="selectDate(day.iso)"
                    :class="[
                        'flex h-12 flex-col items-center justify-center rounded-lg border px-1 text-center transition-colors cursor-pointer tabular-nums',
                        index >= 7 ? 'hidden md:flex' : 'flex',
                        day.iso === filters.date
                            ? 'border-[#BE123C] bg-[#BE123C] text-white'
                            : 'border-slate-200 bg-white text-slate-700 hover:border-[#BE123C]/50 hover:bg-rose-50/40',
                    ]"
                >
                    <span
                        :class="[
                            'text-[10px] font-semibold uppercase tracking-wider leading-none',
                            day.iso === filters.date ? 'text-rose-100' : 'text-slate-400',
                        ]"
                    >
                        {{ day.weekday }}
                    </span>
                    <span class="mt-1 text-sm font-bold leading-none">{{ day.day }}</span>
                </button>
            </div>

            <button
                type="button"
                @click="shiftDateStrip(7)"
                aria-label="Next week"
                class="inline-flex h-12 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:border-[#BE123C] hover:text-[#BE123C] cursor-pointer transition-colors"
            >
                <ChevronsRight class="h-4 w-4" />
            </button>
        </div>
    </section>

    <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6">
        <div class="mb-4 flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 lg:hidden">
            <div>
                <p class="text-sm font-bold text-slate-900">{{ fromLocationName }} → {{ toLocationName }}</p>
                <p class="text-xs text-slate-500 tabular-nums">{{ filters.date }}</p>
            </div>
            <button
                type="button"
                @click="mobileFiltersOpen = !mobileFiltersOpen"
                class="inline-flex items-center gap-1.5 rounded-lg border border-[#BE123C]/40 bg-rose-50/60 px-3 py-1.5 text-xs font-semibold text-[#BE123C] cursor-pointer"
            >
                <SlidersHorizontal class="h-3.5 w-3.5" />
                <span>{{ mobileFiltersOpen ? 'Hide Filters' : 'Filters' }}</span>
            </button>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <aside :class="['lg:col-span-3', mobileFiltersOpen ? 'block' : 'hidden lg:block']">
                <div class="rounded-xl border border-slate-200 bg-white p-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <div class="flex items-center gap-2 text-sm font-bold text-slate-900">
                            <SlidersHorizontal class="h-4 w-4 text-[#BE123C]" />
                            <span>All Filters</span>
                        </div>
                        <button
                            v-if="hasActiveFilters"
                            type="button"
                            @click="clearAllFilters"
                            class="text-xs font-semibold text-[#BE123C] hover:text-[#9F1239] cursor-pointer"
                        >
                            Clear All
                        </button>
                    </div>

                    <div class="divide-y divide-slate-100">
                        <div class="py-3.5">
                            <button
                                type="button"
                                @click="openFilterSections.ac = !openFilterSections.ac"
                                class="flex w-full items-center justify-between text-xs font-semibold uppercase tracking-wider text-[#BE123C] cursor-pointer"
                            >
                                <span>AC / Non-AC</span>
                                <ChevronDown :class="['h-4 w-4 transition-transform', openFilterSections.ac ? 'rotate-180' : '']" />
                            </button>
                            <div v-if="openFilterSections.ac" class="mt-3 grid grid-cols-2 gap-2">
                                <button
                                    type="button"
                                    @click="acCategoryFilter = acCategoryFilter === 'non_ac' ? '' : 'non_ac'"
                                    :class="[
                                        'flex flex-col items-center justify-center gap-1 rounded-lg border px-2 py-2.5 text-xs font-semibold transition-colors cursor-pointer',
                                        acCategoryFilter === 'non_ac'
                                            ? 'border-[#BE123C] bg-rose-50 text-[#BE123C]'
                                            : 'border-slate-200 bg-slate-50 text-slate-700 hover:border-slate-300',
                                    ]"
                                >
                                    <Wind class="h-4 w-4" />
                                    <span>Non-AC</span>
                                </button>
                                <button
                                    type="button"
                                    @click="acCategoryFilter = acCategoryFilter === 'ac' ? '' : 'ac'"
                                    :class="[
                                        'flex flex-col items-center justify-center gap-1 rounded-lg border px-2 py-2.5 text-xs font-semibold transition-colors cursor-pointer',
                                        acCategoryFilter === 'ac'
                                            ? 'border-[#BE123C] bg-rose-50 text-[#BE123C]'
                                            : 'border-slate-200 bg-slate-50 text-slate-700 hover:border-slate-300',
                                    ]"
                                >
                                    <Snowflake class="h-4 w-4" />
                                    <span>AC</span>
                                </button>
                            </div>
                        </div>

                        <div class="py-3.5">
                            <button
                                type="button"
                                @click="openFilterSections.busType = !openFilterSections.busType"
                                class="flex w-full items-center justify-between text-xs font-semibold uppercase tracking-wider text-[#BE123C] cursor-pointer"
                            >
                                <span>Coach Type</span>
                                <ChevronDown :class="['h-4 w-4 transition-transform', openFilterSections.busType ? 'rotate-180' : '']" />
                            </button>
                            <div v-if="openFilterSections.busType" class="mt-3 flex flex-wrap gap-1.5">
                                <button
                                    v-for="opt in busTypeOptions"
                                    :key="opt.value"
                                    type="button"
                                    @click="toggleArrayItem(selectedBusTypes, opt.value)"
                                    :class="[
                                        'rounded-md border px-2.5 py-1 text-xs font-medium transition-colors cursor-pointer',
                                        selectedBusTypes.includes(opt.value)
                                            ? 'border-[#BE123C] bg-[#BE123C] text-white'
                                            : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300',
                                    ]"
                                >
                                    {{ opt.label }}
                                </button>
                            </div>
                        </div>

                        <div class="py-3.5">
                            <button
                                type="button"
                                @click="openFilterSections.time = !openFilterSections.time"
                                class="flex w-full items-center justify-between text-xs font-semibold uppercase tracking-wider text-[#BE123C] cursor-pointer"
                            >
                                <span>Departure Time</span>
                                <ChevronDown :class="['h-4 w-4 transition-transform', openFilterSections.time ? 'rotate-180' : '']" />
                            </button>
                            <div v-if="openFilterSections.time" class="mt-3 grid grid-cols-2 gap-2">
                                <button
                                    v-for="slot in timeSlots"
                                    :key="slot.id"
                                    type="button"
                                    @click="toggleArrayItem(selectedTimeSlots, slot.id)"
                                    :class="[
                                        'flex flex-col items-center justify-center rounded-lg border px-2 py-2 text-center transition-colors cursor-pointer',
                                        selectedTimeSlots.includes(slot.id)
                                            ? 'border-[#BE123C] bg-rose-50 text-[#BE123C]'
                                            : 'border-slate-200 bg-slate-50 text-slate-700 hover:border-slate-300',
                                    ]"
                                >
                                    <component :is="slot.icon" class="h-3.5 w-3.5" />
                                    <span class="mt-1 text-[11px] font-semibold leading-tight">{{ slot.label }}</span>
                                    <span class="text-[10px] opacity-75 tabular-nums">{{ slot.range }}</span>
                                </button>
                            </div>
                        </div>

                        <div v-if="availableOperators.length > 0" class="pt-3.5">
                            <button
                                type="button"
                                @click="openFilterSections.operators = !openFilterSections.operators"
                                class="flex w-full items-center justify-between text-xs font-semibold uppercase tracking-wider text-[#BE123C] cursor-pointer"
                            >
                                <span>Bus Operators</span>
                                <ChevronDown :class="['h-4 w-4 transition-transform', openFilterSections.operators ? 'rotate-180' : '']" />
                            </button>
                            <div v-if="openFilterSections.operators" class="mt-3 space-y-2">
                                <label
                                    v-for="op in availableOperators"
                                    :key="op.id"
                                    class="flex items-center gap-2.5 text-xs font-medium text-slate-700 cursor-pointer"
                                >
                                    <input
                                        type="checkbox"
                                        :checked="selectedOperatorIds.includes(op.id)"
                                        @change="toggleArrayItem(selectedOperatorIds, op.id)"
                                        class="h-3.5 w-3.5 rounded border-slate-300 text-[#BE123C] focus:ring-[#BE123C]"
                                    />
                                    <span>{{ op.name }}</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </aside>

            <div class="space-y-4 lg:col-span-9">
                <div class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex flex-wrap items-center gap-4">
                        <div>
                            <h1 class="text-base font-bold text-slate-900">Available Buses</h1>
                            <p class="text-xs font-semibold text-[#BE123C] tabular-nums">
                                {{ filteredTrips.length }} {{ filteredTrips.length === 1 ? 'Bus' : 'Buses' }}
                            </p>
                        </div>

                        <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-600 cursor-pointer">
                            <input
                                v-model="availableOnly"
                                type="checkbox"
                                class="h-3.5 w-3.5 rounded border-slate-300 text-[#BE123C] focus:ring-[#BE123C]"
                            />
                            <span>Available Seats Only</span>
                        </label>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            v-for="opt in [
                                { key: 'price', label: 'Price' },
                                { key: 'time', label: 'Time' },
                                { key: 'seats', label: 'Seats' },
                            ]"
                            :key="opt.key"
                            type="button"
                            @click="toggleSort(opt.key)"
                            :class="[
                                'inline-flex items-center gap-1.5 rounded-lg border px-3 py-1.5 text-xs font-semibold transition-colors cursor-pointer',
                                sortBy === opt.key
                                    ? 'border-[#BE123C] bg-rose-50/70 text-[#BE123C]'
                                    : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300',
                            ]"
                        >
                            <span>{{ opt.label }}</span>
                            <ArrowUpDown class="h-3 w-3" />
                        </button>
                    </div>
                </div>

                <EmptyState
                    v-if="filteredTrips.length === 0"
                    title="No buses match your filters"
                    description="Try clearing a filter or choosing a different travel date from the calendar strip above."
                />

                <div v-else class="space-y-3.5">
                    <div
                        v-for="(trip, idx) in filteredTrips"
                        :key="trip.id"
                        :class="[
                            'overflow-hidden rounded-xl border bg-white transition-colors',
                            idx === 0 && sortBy === 'time' && sortDir === 'asc'
                                ? 'border-emerald-300'
                                : 'border-slate-200 hover:border-slate-300',
                        ]"
                    >
                        <div
                            v-if="idx === 0 && sortBy === 'time' && sortDir === 'asc'"
                            class="flex items-center gap-1.5 border-b border-emerald-200/70 bg-emerald-50/80 px-4 py-1.5 text-xs font-semibold text-emerald-700"
                        >
                            <Clock class="h-3.5 w-3.5" />
                            <span>Earliest Departure</span>
                        </div>

                        <div class="grid grid-cols-1 gap-4 p-4 sm:p-5 md:grid-cols-12 md:items-center">
                            <div class="space-y-1.5 md:col-span-4">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-base font-bold text-slate-900">{{ trip.operator?.name }}</h3>
                                    <Badge :variant="trip.bus?.bus_type === 'non_ac' ? 'neutral' : 'info'">
                                        {{ busTypeLabel[trip.bus?.bus_type] || trip.bus?.bus_type }}
                                    </Badge>
                                </div>
                                <p class="text-xs font-medium text-slate-500">
                                    {{ trip.bus?.name }} · {{ trip.bus?.seat_layout_type }} Layout
                                </p>
                            </div>

                            <div class="flex items-center justify-between gap-3 md:col-span-5">
                                <div class="min-w-0">
                                    <p class="text-base font-bold text-slate-900 tabular-nums">
                                        {{ formatTime(trip.departure_at) }}
                                    </p>
                                    <p class="truncate text-xs text-slate-500">
                                        {{ primaryCounterName(trip, 'boarding', trip.route?.origin?.name) }}
                                    </p>
                                </div>

                                <div class="flex flex-1 flex-col items-center px-2">
                                    <div class="flex w-full items-center gap-1">
                                        <span class="h-1.5 w-1.5 rounded-full bg-slate-300" />
                                        <span class="h-px flex-1 border-t border-dashed border-slate-300" />
                                        <Bus class="h-3.5 w-3.5 text-[#BE123C]" />
                                        <span class="h-px flex-1 border-t border-dashed border-slate-300" />
                                        <span class="h-1.5 w-1.5 rounded-full bg-slate-300" />
                                    </div>
                                    <span class="mt-1 text-[11px] font-medium text-slate-500 tabular-nums">
                                        {{ formatDuration(trip) }}
                                    </span>
                                </div>

                                <div class="min-w-0 text-right">
                                    <p class="text-base font-bold text-slate-900 tabular-nums">
                                        {{ formatTime(trip.arrival_at) }}
                                    </p>
                                    <p class="truncate text-xs text-slate-500">
                                        {{ primaryCounterName(trip, 'dropping', trip.route?.destination?.name) }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center justify-between gap-4 border-t border-slate-100 pt-3 md:col-span-3 md:flex-col md:items-end md:border-t-0 md:pt-0">
                                <div class="md:text-right">
                                    <p class="text-xl font-bold text-[#BE123C] tabular-nums">৳ {{ trip.base_fare }}</p>
                                    <p class="text-xs text-slate-500 tabular-nums">
                                        Seats left:
                                        <span class="font-semibold text-slate-800">{{ trip.available_seats_count }}</span>
                                    </p>
                                </div>

                                <Button
                                    v-if="trip.available_seats_count > 0"
                                    size="sm"
                                    @click="activeSeatModalTrip = trip"
                                >
                                    View Seats
                                </Button>
                                <Button v-else size="sm" disabled>Sold Out</Button>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 bg-slate-50/60 px-4 py-2.5 sm:px-5">
                            <button
                                type="button"
                                @click="expandedStopsTripId = expandedStopsTripId === trip.id ? null : trip.id"
                                class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-600 hover:text-[#BE123C] cursor-pointer transition-colors"
                            >
                                <MapPin class="h-3.5 w-3.5 text-[#BE123C]" />
                                <span>Boarding / Dropping Points</span>
                                <ChevronDown
                                    :class="[
                                        'h-3.5 w-3.5 transition-transform',
                                        expandedStopsTripId === trip.id ? 'rotate-180' : '',
                                    ]"
                                />
                            </button>

                            <span v-if="trip.route?.distance_km" class="text-xs text-slate-500 tabular-nums">
                                {{ trip.route.origin?.name }} → {{ trip.route.destination?.name }} · {{ trip.route.distance_km }} km
                            </span>
                        </div>

                        <div
                            v-if="expandedStopsTripId === trip.id"
                            class="grid grid-cols-1 gap-4 border-t border-slate-100 bg-slate-50/40 px-4 py-3.5 sm:grid-cols-2 sm:px-5"
                        >
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Boarding Counters</p>
                                <ul class="mt-2 space-y-1.5">
                                    <li
                                        v-for="stop in getStopsByType(trip, 'boarding')"
                                        :key="stop.id"
                                        class="flex items-start justify-between gap-2 text-xs text-slate-700"
                                    >
                                        <span>{{ stop.counter?.name }}</span>
                                        <span class="shrink-0 font-semibold text-slate-900 tabular-nums">{{ formatTime(stop.stop_time) }}</span>
                                    </li>
                                </ul>
                            </div>

                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Dropping Counters</p>
                                <ul class="mt-2 space-y-1.5">
                                    <li
                                        v-for="stop in getStopsByType(trip, 'dropping')"
                                        :key="stop.id"
                                        class="flex items-start justify-between gap-2 text-xs text-slate-700"
                                    >
                                        <span>{{ stop.counter?.name }}</span>
                                        <span class="shrink-0 font-semibold text-slate-900 tabular-nums">{{ formatTime(stop.stop_time) }}</span>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <SeatSelectionModal
        :trip-id="activeSeatModalTrip?.id ?? null"
        :initial-trip="activeSeatModalTrip"
        @close="activeSeatModalTrip = null"
    />
</template>
