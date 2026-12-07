<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import { AlertBanner, Badge, Button, Card, Select } from '@/components/common';
import InteractiveSeatMap from '@/components/domain/InteractiveSeatMap.vue';

const props = defineProps({
    trip: {
        type: Object,
        required: true,
    },
    seats: {
        type: Array,
        required: true,
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user);
const isStaffUser = computed(() => Boolean(user.value && user.value.role !== 'passenger'));

const liveSeats = ref([...props.seats]);
const selectedSeats = ref(
    props.seats.filter((s) => s.is_mine).map((s) => s.seat_number),
);
const lockError = ref('');
const toggling = ref(false);
let pollTimer = null;

const getXsrfToken = () => {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
};

const refreshSeatStatus = async () => {
    try {
        const res = await fetch(`/trips/${props.trip.id}/seats/status`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        if (!res.ok) return;
        const data = await res.json();
        liveSeats.value = data.seats;
        selectedSeats.value = data.seats
            .filter((s) => s.is_mine)
            .map((s) => s.seat_number);
    } catch {
        // ignore transient network errors during polling
    }
};

onMounted(() => {
    pollTimer = setInterval(refreshSeatStatus, 3000);
    window.addEventListener('focus', refreshSeatStatus);
});

onUnmounted(() => {
    if (pollTimer) clearInterval(pollTimer);
    window.removeEventListener('focus', refreshSeatStatus);
});

const boardingStops = computed(() =>
    (props.trip.stops || [])
        .filter((s) => s.type === 'boarding')
        .map((s) => ({
            label: `${s.counter?.name} (${new Date(s.stop_time).toLocaleTimeString('en-BD', { hour: '2-digit', minute: '2-digit' })})`,
            value: s.id,
        })),
);

const droppingStops = computed(() =>
    (props.trip.stops || [])
        .filter((s) => s.type === 'dropping')
        .map((s) => ({
            label: `${s.counter?.name} (${new Date(s.stop_time).toLocaleTimeString('en-BD', { hour: '2-digit', minute: '2-digit' })})`,
            value: s.id,
        })),
);

const form = useForm({
    seat_numbers: [],
    boarding_stop_id: boardingStops.value[0]?.value ?? '',
    dropping_stop_id: droppingStops.value[0]?.value ?? '',
});

const seatFareMap = computed(() =>
    Object.fromEntries(liveSeats.value.map((s) => [s.seat_number, Number(s.fare)])),
);

const totalFare = computed(() =>
    selectedSeats.value.reduce((sum, code) => sum + (seatFareMap.value[code] || 0), 0),
);

const toggleSeat = async (code) => {
    lockError.value = '';
    if (isStaffUser.value) {
        lockError.value = 'Only passenger accounts can book seats via online booking.';
        return;
    }

    if (toggling.value) return;
    toggling.value = true;

    try {
        const res = await fetch(`/trips/${props.trip.id}/seats/toggle`, {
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
            await refreshSeatStatus();
            return;
        }

        liveSeats.value = data.seats;
        selectedSeats.value = data.seats
            .filter((s) => s.is_mine)
            .map((s) => s.seat_number);
    } finally {
        toggling.value = false;
    }
};

const submit = () => {
    form.seat_numbers = [...selectedSeats.value];
    form.post(`/trips/${props.trip.id}/hold`);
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
    <Head :title="`Select Seats — ${trip.operator?.name}`" />

    <div class="mx-auto max-w-6xl space-y-6 px-4 py-6 sm:px-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <Link
                    href="/"
                    class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-600 hover:text-[#BE123C]"
                >
                    <ArrowLeft class="h-3.5 w-3.5" />
                    Back to search
                </Link>
                <h1 class="mt-2 text-xl font-semibold text-slate-900">
                    {{ trip.operator?.name }} · {{ trip.route?.origin?.name }} → {{ trip.route?.destination?.name }}
                </h1>
                <p class="text-sm text-slate-500 mt-0.5 tabular-nums">
                    {{ trip.bus?.name }} · Departs {{ formatDateTime(trip.departure_at) }}
                </p>
            </div>
            <Badge variant="neutral">{{ trip.bus?.bus_type?.toUpperCase() }}</Badge>
        </div>

        <AlertBanner
            v-if="lockError || form.errors.seat_numbers"
            variant="danger"
            :message="lockError || form.errors.seat_numbers"
        />

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <div class="lg:col-span-7">
                <Card title="Select Seats" subtitle="Clicked seats are locked immediately for 10 minutes.">
                    <InteractiveSeatMap
                        :seat-map="trip.bus?.seat_map || { rows: [] }"
                        :seats="liveSeats"
                        :selected="selectedSeats"
                        :bus-type="trip.bus?.bus_type || ''"
                        @toggle="toggleSeat"
                    />
                </Card>
            </div>

            <div class="lg:col-span-5">
                <Card title="Trip Summary">
                    <form @submit.prevent="submit" class="space-y-4">
                        <div class="space-y-2 border-b border-slate-200 pb-4 text-sm">
                            <div class="flex justify-between">
                                <span class="text-slate-500">Selected Seats</span>
                                <span class="font-semibold text-slate-900 tabular-nums">
                                    {{ selectedSeats.length > 0 ? selectedSeats.join(', ') : 'None' }}
                                </span>
                            </div>
                            <div class="flex justify-between">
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
                            <Link href="/login" class="block">
                                <Button full-width size="lg">Sign in to Select & Book Seats</Button>
                            </Link>
                        </template>
                    </form>
                </Card>
            </div>
        </div>
    </div>
</template>
