<script setup>
import { computed, onUnmounted, ref, watch } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { ExternalLink, LoaderCircle, X } from '@lucide/vue';
import { AlertBanner, Badge, Button, Select } from '@/components/common';
import InteractiveSeatMap from '@/components/domain/InteractiveSeatMap.vue';

const props = defineProps({
    tripId: {
        type: Number,
        default: null,
    },
    initialTrip: {
        type: Object,
        default: null,
    },
});

const emit = defineEmits(['close']);

const page = usePage();
const user = computed(() => page.props.auth?.user);
const isStaffUser = computed(() => Boolean(user.value && user.value.role !== 'passenger'));

const loading = ref(false);
const tripData = ref(null);
const liveSeats = ref([]);
const selectedSeats = ref([]);
const lockError = ref('');
const toggling = ref(false);
let pollTimer = null;

const form = useForm({
    seat_numbers: [],
    boarding_stop_id: '',
    dropping_stop_id: '',
});

const getXsrfToken = () => {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
};

const activeTrip = computed(() => tripData.value || props.initialTrip);

const boardingStops = computed(() =>
    (activeTrip.value?.stops || [])
        .filter((s) => s.type === 'boarding')
        .sort((a, b) => a.sort_order - b.sort_order)
        .map((s) => ({
            label: `${s.counter?.name} (${new Date(s.stop_time).toLocaleTimeString('en-BD', { hour: '2-digit', minute: '2-digit' })})`,
            value: s.id,
        })),
);

const droppingStops = computed(() =>
    (activeTrip.value?.stops || [])
        .filter((s) => s.type === 'dropping')
        .sort((a, b) => a.sort_order - b.sort_order)
        .map((s) => ({
            label: `${s.counter?.name} (${new Date(s.stop_time).toLocaleTimeString('en-BD', { hour: '2-digit', minute: '2-digit' })})`,
            value: s.id,
        })),
);

const seatFareMap = computed(() =>
    Object.fromEntries(liveSeats.value.map((s) => [s.seat_number, Number(s.fare)])),
);

const totalFare = computed(() =>
    selectedSeats.value.reduce((sum, code) => sum + (seatFareMap.value[code] || 0), 0),
);

const fetchStatus = async (id, initial = false) => {
    if (!id) return;
    if (initial) loading.value = true;

    try {
        const res = await fetch(`/trips/${id}/seats/status`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        if (!res.ok) return;
        const data = await res.json();
        if (data.trip) {
            tripData.value = data.trip;
        }
        liveSeats.value = data.seats || [];
        selectedSeats.value = liveSeats.value
            .filter((s) => s.is_mine)
            .map((s) => s.seat_number);

        if (initial) {
            form.boarding_stop_id = boardingStops.value[0]?.value ?? '';
            form.dropping_stop_id = droppingStops.value[0]?.value ?? '';
        }
    } catch {
        // ignore transient network errors
    } finally {
        if (initial) loading.value = false;
    }
};

const stopPolling = () => {
    if (pollTimer) {
        clearInterval(pollTimer);
        pollTimer = null;
    }
};

const handleKeydown = (e) => {
    if (e.key === 'Escape' && props.tripId) {
        emit('close');
    }
};

watch(
    () => props.tripId,
    (newId) => {
        stopPolling();
        lockError.value = '';
        form.clearErrors();

        if (newId) {
            tripData.value = null;
            liveSeats.value = [];
            selectedSeats.value = [];
            fetchStatus(newId, true);
            pollTimer = setInterval(() => fetchStatus(newId, false), 3000);
            window.addEventListener('keydown', handleKeydown);
            document.body.style.overflow = 'hidden';
        } else {
            window.removeEventListener('keydown', handleKeydown);
            document.body.style.overflow = '';
        }
    },
    { immediate: true },
);

onUnmounted(() => {
    stopPolling();
    window.removeEventListener('keydown', handleKeydown);
    document.body.style.overflow = '';
});

const toggleSeat = async (code) => {
    if (!props.tripId || toggling.value) return;
    if (isStaffUser.value) {
        lockError.value = 'Only passenger accounts can book seats via online booking.';
        return;
    }
    lockError.value = '';
    toggling.value = true;

    try {
        const res = await fetch(`/trips/${props.tripId}/seats/toggle`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-XSRF-TOKEN': getXsrfToken(),
            },
            credentials: 'same-origin',
            body: JSON.stringify({ seat_number: code }),
        });

        const data = await res.json();

        if (!res.ok) {
            lockError.value = data.errors?.seat_number?.[0] || data.message || 'Seat is no longer available.';
            await fetchStatus(props.tripId, false);
            return;
        }

        liveSeats.value = data.seats || [];
        selectedSeats.value = liveSeats.value
            .filter((s) => s.is_mine)
            .map((s) => s.seat_number);
    } finally {
        toggling.value = false;
    }
};

const submit = () => {
    if (!props.tripId) return;
    form.seat_numbers = [...selectedSeats.value];
    form.post(`/trips/${props.tripId}/hold`);
};

const formatDateTime = (val) => {
    if (!val) return '—';
    return new Date(val).toLocaleString('en-BD', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
};
</script>

<template>
    <div
        v-if="tripId"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-3 backdrop-blur-xs sm:p-5"
        @click.self="emit('close')"
    >
        <div class="flex max-h-[92vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl">
            <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-5 py-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-base font-bold text-slate-900 sm:text-lg">
                            {{ activeTrip?.operator?.name }}
                        </h2>
                        <Badge variant="neutral">{{ activeTrip?.bus?.bus_type?.toUpperCase() }}</Badge>
                    </div>
                    <p class="mt-0.5 text-xs text-slate-500 tabular-nums sm:text-sm">
                        {{ activeTrip?.bus?.name }} · {{ activeTrip?.route?.origin?.name }} → {{ activeTrip?.route?.destination?.name }} · Departs {{ formatDateTime(activeTrip?.departure_at) }}
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <Link
                        :href="`/trips/${tripId}/seats`"
                        class="hidden items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-600 hover:border-[#BE123C] hover:text-[#BE123C] sm:inline-flex"
                    >
                        <span>Full Page</span>
                        <ExternalLink class="h-3 w-3" />
                    </Link>
                    <button
                        type="button"
                        @click="emit('close')"
                        aria-label="Close modal"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-100 hover:text-slate-900 cursor-pointer"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>
            </div>

            <div class="flex-1 overflow-y-auto p-5">
                <div v-if="loading" class="flex min-h-[260px] flex-col items-center justify-center gap-2 text-sm text-slate-500">
                    <LoaderCircle class="h-6 w-6 animate-spin text-[#BE123C]" />
                    <span>Loading live seat map...</span>
                </div>

                <div v-else class="space-y-4">
                    <AlertBanner
                        v-if="lockError || form.errors.seat_numbers"
                        variant="danger"
                        :message="lockError || form.errors.seat_numbers"
                    />

                    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                        <div class="rounded-xl border border-slate-200 bg-slate-50/40 p-4 lg:col-span-7">
                            <p class="mb-3 text-xs text-slate-500">
                                Click seats to lock them exclusively for 10 minutes.
                            </p>
                            <InteractiveSeatMap
                                :seat-map="tripData?.bus?.seat_map || { rows: [] }"
                                :seats="liveSeats"
                                :selected="selectedSeats"
                                :bus-type="tripData?.bus?.bus_type || ''"
                                @toggle="toggleSeat"
                            />
                        </div>

                        <div class="lg:col-span-5">
                            <form @submit.prevent="submit" class="space-y-4 rounded-xl border border-slate-200 bg-white p-4">
                                <h3 class="text-sm font-bold text-slate-900">Booking Summary</h3>

                                <div class="space-y-2 border-b border-slate-200 pb-3.5 text-sm">
                                    <div class="flex justify-between gap-2">
                                        <span class="text-slate-500">Selected Seats</span>
                                        <span class="text-right font-semibold text-slate-900 tabular-nums">
                                            {{ selectedSeats.length > 0 ? selectedSeats.join(', ') : 'None' }}
                                        </span>
                                    </div>
                                    <div class="flex justify-between gap-2">
                                        <span class="text-slate-500">Total Fare</span>
                                        <span class="text-lg font-bold text-[#BE123C] tabular-nums">
                                            ৳ {{ totalFare }}
                                        </span>
                                    </div>
                                </div>

                                <Select
                                    v-if="boardingStops.length > 0"
                                    v-model="form.boarding_stop_id"
                                    label="Boarding Point"
                                    :options="boardingStops"
                                    :error="form.errors.boarding_stop_id"
                                />

                                <Select
                                    v-if="droppingStops.length > 0"
                                    v-model="form.dropping_stop_id"
                                    label="Dropping Point"
                                    :options="droppingStops"
                                    :error="form.errors.dropping_stop_id"
                                />

                                <template v-if="isStaffUser">
                                    <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">
                                        Signed in as <strong>{{ user.role_label || user.role }}</strong>. Online booking is restricted to passenger accounts.
                                    </div>
                                    <Link
                                        :href="user.role === 'counter_master' ? '/counter/trips' : '/dashboard'"
                                        class="block"
                                    >
                                        <Button full-width size="lg" variant="secondary">
                                            {{ user.role === 'counter_master' ? 'Open Counter POS' : 'Go to Dashboard' }}
                                        </Button>
                                    </Link>
                                </template>
                                <template v-else-if="user">
                                    <Button
                                        type="submit"
                                        full-width
                                        size="lg"
                                        :disabled="selectedSeats.length === 0"
                                        :loading="form.processing"
                                    >
                                        Continue to Checkout
                                    </Button>
                                </template>
                                <template v-else>
                                    <Link :href="`/trips/${tripId}/seats`" class="block">
                                        <Button full-width size="lg">Sign in to Select &amp; Book Seats</Button>
                                    </Link>
                                </template>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
