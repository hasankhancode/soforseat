<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Ticket } from '@lucide/vue';
import { AlertBanner, Badge, Button, Card, DataTable, Input, Select } from '@/components/common';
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
    manifest: {
        type: Array,
        default: () => [],
    },
});

const liveSeats = ref([...props.seats]);
const selectedSeats = ref(
    props.seats.filter((s) => s.is_mine).map((s) => s.seat_number),
);
const lockError = ref('');
const toggling = ref(false);
const manifestSearch = ref('');
const manifestSource = ref('');
let pollTimer = null;

const getXsrfToken = () => {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
};

const refreshSeatStatus = async () => {
    try {
        const res = await fetch(`/counter/trips/${props.trip.id}/seats/status`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        if (!res.ok) return;
        const data = await res.json();
        liveSeats.value = data.seats || [];
        selectedSeats.value = liveSeats.value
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

const sourceOptions = [
    { label: 'All Sources', value: '' },
    { label: 'Online', value: 'online' },
    { label: 'Counter', value: 'counter' },
];

const filteredManifest = computed(() => {
    const q = manifestSearch.value.trim().toLowerCase();
    return props.manifest.filter((row) => {
        if (manifestSource.value && row.source !== manifestSource.value) return false;
        if (!q) return true;
        return (
            row.pnr.toLowerCase().includes(q) ||
            row.passenger_name.toLowerCase().includes(q) ||
            row.passenger_phone.toLowerCase().includes(q) ||
            row.seats.toLowerCase().includes(q)
        );
    });
});

const boardingStops = computed(() =>
    (props.trip.stops || [])
        .filter((s) => s.type === 'boarding')
        .map((s) => ({
            label: `${s.counter?.name}`,
            value: s.id,
        })),
);

const droppingStops = computed(() =>
    (props.trip.stops || [])
        .filter((s) => s.type === 'dropping')
        .map((s) => ({
            label: `${s.counter?.name}`,
            value: s.id,
        })),
);

const form = useForm({
    seat_numbers: [],
    passenger_name: '',
    passenger_phone: '',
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
    if (toggling.value) return;
    toggling.value = true;

    try {
        const res = await fetch(`/counter/trips/${props.trip.id}/seats/toggle`, {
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

        liveSeats.value = data.seats || [];
        selectedSeats.value = liveSeats.value
            .filter((s) => s.is_mine)
            .map((s) => s.seat_number);
    } finally {
        toggling.value = false;
    }
};

const submit = () => {
    form.seat_numbers = [...selectedSeats.value];
    form.post(`/counter/trips/${props.trip.id}/sell`);
};

const manifestColumns = [
    { key: 'pnr', label: 'PNR' },
    { key: 'passenger_name', label: 'Passenger' },
    { key: 'passenger_phone', label: 'Mobile' },
    { key: 'seats', label: 'Seats' },
    { key: 'source', label: 'Source' },
    { key: 'total_amount', label: 'Fare (৳)', align: 'right', numeric: true },
    { key: 'actions', label: 'Ticket', align: 'right' },
];
</script>

<template>
    <Head :title="`Counter POS — ${trip.route?.origin?.name} to ${trip.route?.destination?.name}`" />

    <div class="space-y-6">
        <div>
            <Link
                href="/counter/trips"
                class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-600 hover:text-[#BE123C]"
            >
                <ArrowLeft class="h-3.5 w-3.5" />
                Back to trips
            </Link>
            <h1 class="mt-2 text-xl font-semibold text-slate-900">
                Counter POS · {{ trip.route?.origin?.name }} → {{ trip.route?.destination?.name }}
            </h1>
            <p class="text-sm text-slate-500 mt-0.5">{{ trip.bus?.name }}</p>
        </div>

        <AlertBanner
            v-if="lockError || form.errors.seat_numbers"
            variant="danger"
            :message="lockError || form.errors.seat_numbers"
        />

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <div class="lg:col-span-6">
                <Card title="Select Seats (Max 8)">
                    <InteractiveSeatMap
                        :seat-map="trip.bus?.seat_map || { rows: [] }"
                        :seats="liveSeats"
                        :selected="selectedSeats"
                        :bus-type="trip.bus?.bus_type || ''"
                        :max-select="8"
                        @toggle="toggleSeat"
                    />
                </Card>
            </div>

            <div class="lg:col-span-6">
                <Card title="Walk-In Passenger & Cash Payment">
                    <form @submit.prevent="submit" class="space-y-4">
                        <div class="flex items-center justify-between border-b border-slate-200 pb-3 text-sm">
                            <span class="text-slate-600">
                                Seats:
                                <strong class="text-slate-900 tabular-nums">
                                    {{ selectedSeats.length > 0 ? selectedSeats.join(', ') : 'None' }}
                                </strong>
                            </span>
                            <span class="text-lg font-bold text-[#BE123C] tabular-nums">৳ {{ totalFare }}</span>
                        </div>

                        <Input
                            v-model="form.passenger_name"
                            label="Passenger Name"
                            placeholder="e.g. Rahim Uddin"
                            required
                            :error="form.errors.passenger_name"
                        />

                        <Input
                            v-model="form.passenger_phone"
                            type="tel"
                            inputmode="tel"
                            label="Mobile Number"
                            placeholder="01711223344"
                            required
                            :error="form.errors.passenger_phone"
                        >
                            <template #prefix>+88</template>
                        </Input>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <Select
                                v-if="boardingStops.length > 0"
                                v-model="form.boarding_stop_id"
                                label="Boarding Point"
                                :options="boardingStops"
                            />
                            <Select
                                v-if="droppingStops.length > 0"
                                v-model="form.dropping_stop_id"
                                label="Dropping Point"
                                :options="droppingStops"
                            />
                        </div>

                        <Button
                            type="submit"
                            full-width
                            size="lg"
                            :disabled="selectedSeats.length === 0"
                            :loading="form.processing"
                        >
                            Confirm Cash Ticket (৳ {{ totalFare }})
                        </Button>
                    </form>
                </Card>
            </div>
        </div>

        <Card title="Passenger Manifest" subtitle="Search by PNR, passenger name, phone, or seat." :padded="false">
            <div class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row">
                <div class="flex-1">
                    <Input
                        v-model="manifestSearch"
                        placeholder="Search PNR, name, mobile, or seat (e.g. A1)..."
                    />
                </div>
                <div class="w-full sm:w-44">
                    <Select v-model="manifestSource" :options="sourceOptions" />
                </div>
            </div>

            <DataTable :columns="manifestColumns" :rows="filteredManifest" empty-text="No matching passengers found.">
                <template #cell-pnr="{ value }">
                    <span class="font-mono font-semibold text-slate-900">{{ value }}</span>
                </template>
                <template #cell-passenger_phone="{ value }">
                    <span class="tabular-nums">{{ value }}</span>
                </template>
                <template #cell-seats="{ value }">
                    <span class="font-semibold tabular-nums">{{ value }}</span>
                </template>
                <template #cell-source="{ value }">
                    <Badge :variant="value === 'counter' ? 'info' : 'success'">{{ value }}</Badge>
                </template>
                <template #cell-total_amount="{ value }">
                    <span class="tabular-nums">৳ {{ value }}</span>
                </template>
                <template #cell-actions="{ row }">
                    <Link :href="`/bookings/${row.id}/ticket`">
                        <Button variant="ghost" size="sm">
                            <Ticket class="h-3.5 w-3.5" />
                            Ticket
                        </Button>
                    </Link>
                </template>
            </DataTable>
        </Card>
    </div>
</template>
