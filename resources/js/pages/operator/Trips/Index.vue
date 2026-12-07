<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import {
    AlertBanner,
    Badge,
    Button,
    Card,
    DataTable,
    Input,
    Modal,
    Pagination,
    Select,
} from '@/components/common';

const props = defineProps({
    trips: {
        type: Object,
        required: true,
    },
    routes: {
        type: Array,
        required: true,
    },
    buses: {
        type: Array,
        required: true,
    },
    counters: {
        type: Array,
        required: true,
    },
});

const routeOptions = computed(() =>
    props.routes.map((r) => ({
        label: `${r.origin?.name} → ${r.destination?.name}`,
        value: r.id,
    })),
);

const busOptions = computed(() =>
    props.buses.map((b) => ({
        label: `${b.name} (${b.bus_type.toUpperCase()}, ${b.total_seats} seats)`,
        value: b.id,
    })),
);

const counterOptions = computed(() =>
    props.counters.map((c) => ({
        label: `${c.name} (${c.location?.name})`,
        value: c.id,
    })),
);

const statusOptions = [
    { label: 'Scheduled', value: 'scheduled' },
    { label: 'Boarding', value: 'boarding' },
    { label: 'Departed', value: 'departed' },
    { label: 'Completed', value: 'completed' },
    { label: 'Cancelled', value: 'cancelled' },
];

const statusVariant = {
    scheduled: 'info',
    boarding: 'warning',
    departed: 'neutral',
    completed: 'success',
    cancelled: 'danger',
};

const columns = [
    { key: 'route', label: 'Route' },
    { key: 'bus', label: 'Bus' },
    { key: 'departure_at', label: 'Departure' },
    { key: 'base_fare', label: 'Fare (৳)', align: 'right', numeric: true },
    { key: 'seats', label: 'Available', align: 'right', numeric: true },
    { key: 'status', label: 'Status' },
    { key: 'actions', label: 'Actions', align: 'right' },
];

const modalOpen = ref(false);
const editingTrip = ref(null);
const deleteError = ref('');

const form = useForm({
    route_id: '',
    bus_id: '',
    departure_at: '',
    arrival_at: '',
    base_fare: '800',
    status: 'scheduled',
    boarding_counter_id: '',
    dropping_counter_id: '',
});

const formatDateTime = (val) => {
    if (!val) return '—';
    return new Date(val).toLocaleString('en-BD', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
};

const openCreate = () => {
    editingTrip.value = null;
    form.reset();
    form.clearErrors();
    form.route_id = props.routes[0]?.id ?? '';
    form.bus_id = props.buses[0]?.id ?? '';
    form.boarding_counter_id = props.counters[0]?.id ?? '';
    form.dropping_counter_id = props.counters[1]?.id ?? props.counters[0]?.id ?? '';
    form.base_fare = '800';
    modalOpen.value = true;
};

const openEdit = (row) => {
    editingTrip.value = row;
    form.clearErrors();
    form.departure_at = row.departure_at ? row.departure_at.slice(0, 16) : '';
    form.arrival_at = row.arrival_at ? row.arrival_at.slice(0, 16) : '';
    form.base_fare = String(row.base_fare);
    form.status = row.status;
    modalOpen.value = true;
};

const submit = () => {
    if (editingTrip.value) {
        form.put(`/operator/trips/${editingTrip.value.id}`, {
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
        return;
    }

    const boardingStops = form.boarding_counter_id
        ? [{ counter_id: form.boarding_counter_id, stop_time: form.departure_at }]
        : [];
    const droppingStops = form.dropping_counter_id
        ? [{ counter_id: form.dropping_counter_id, stop_time: form.arrival_at }]
        : [];

    form.transform((data) => ({
        route_id: data.route_id,
        bus_id: data.bus_id,
        departure_at: data.departure_at,
        arrival_at: data.arrival_at,
        base_fare: data.base_fare,
        boarding_stops: boardingStops,
        dropping_stops: droppingStops,
    })).post('/operator/trips', {
        onSuccess: () => {
            modalOpen.value = false;
        },
    });
};

const removeTrip = (row) => {
    deleteError.value = '';
    if (!confirm('Delete this scheduled trip?')) return;

    router.delete(`/operator/trips/${row.id}`, {
        onError: (errors) => {
            deleteError.value = errors.trip || 'Unable to delete trip.';
        },
    });
};
</script>

<template>
    <Head title="Trips" />

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-900">Trip Schedules</h1>
                <p class="text-sm text-slate-500 mt-0.5">Schedule departures, fares, and boarding points.</p>
            </div>
            <Button @click="openCreate">
                <Plus class="h-4 w-4" />
                Schedule Trip
            </Button>
        </div>

        <AlertBanner v-if="deleteError" variant="danger" :message="deleteError" />

        <Card :padded="false">
            <DataTable :columns="columns" :rows="trips.data || []" empty-text="No trips scheduled yet.">
                <template #cell-route="{ row }">
                    <span class="font-medium text-slate-900">
                        {{ row.route?.origin?.name }} → {{ row.route?.destination?.name }}
                    </span>
                </template>

                <template #cell-bus="{ row }">
                    <span>{{ row.bus?.name }}</span>
                </template>

                <template #cell-departure_at="{ value }">
                    <span class="tabular-nums">{{ formatDateTime(value) }}</span>
                </template>

                <template #cell-base_fare="{ value }">
                    <span class="tabular-nums">৳ {{ value }}</span>
                </template>

                <template #cell-seats="{ row }">
                    <span class="tabular-nums">
                        {{ row.available_seats_count }} / {{ row.bus?.total_seats ?? 0 }}
                    </span>
                </template>

                <template #cell-status="{ value }">
                    <Badge :variant="statusVariant[value] || 'neutral'">
                        {{ value }}
                    </Badge>
                </template>

                <template #cell-actions="{ row }">
                    <div class="inline-flex items-center gap-1">
                        <Button variant="ghost" size="sm" @click="openEdit(row)">
                            <Pencil class="h-3.5 w-3.5" />
                            Edit
                        </Button>
                        <Button variant="ghost" size="sm" @click="removeTrip(row)">
                            <Trash2 class="h-3.5 w-3.5 text-red-600" />
                        </Button>
                    </div>
                </template>
            </DataTable>
            <div v-if="trips.last_page > 1" class="px-4 pb-4">
                <Pagination :paginator="trips" />
            </div>
        </Card>

        <Modal
            v-model:open="modalOpen"
            :title="editingTrip ? 'Edit Trip' : 'Schedule New Trip'"
            max-width="lg"
        >
            <form @submit.prevent="submit" class="space-y-4">
                <div v-if="!editingTrip" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <Select
                        v-model="form.route_id"
                        label="Route"
                        :options="routeOptions"
                        required
                        :error="form.errors.route_id"
                    />
                    <Select
                        v-model="form.bus_id"
                        label="Bus"
                        :options="busOptions"
                        required
                        :error="form.errors.bus_id"
                    />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <Input
                        v-model="form.departure_at"
                        type="datetime-local"
                        label="Departure Time"
                        required
                        :error="form.errors.departure_at"
                    />
                    <Input
                        v-model="form.arrival_at"
                        type="datetime-local"
                        label="Estimated Arrival"
                        required
                        :error="form.errors.arrival_at"
                    />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <Input
                        v-model="form.base_fare"
                        type="number"
                        label="Ticket Fare (BDT)"
                        required
                        :error="form.errors.base_fare"
                    >
                        <template #prefix>৳</template>
                    </Input>

                    <Select
                        v-if="editingTrip"
                        v-model="form.status"
                        label="Trip Status"
                        :options="statusOptions"
                        required
                        :error="form.errors.status"
                    />
                </div>

                <div v-if="!editingTrip && counters.length > 0" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <Select
                        v-model="form.boarding_counter_id"
                        label="Primary Boarding Counter"
                        :options="counterOptions"
                    />
                    <Select
                        v-model="form.dropping_counter_id"
                        label="Primary Dropping Counter"
                        :options="counterOptions"
                    />
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <Button variant="outline" @click="modalOpen = false">Cancel</Button>
                    <Button type="submit" :loading="form.processing">
                        {{ editingTrip ? 'Save Changes' : 'Schedule Trip' }}
                    </Button>
                </div>
            </form>
        </Modal>
    </div>
</template>
