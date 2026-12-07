<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Badge, Button, Card, DataTable, DatePicker, Input, Pagination, Select } from '@/components/common';

const props = defineProps({
    trips: {
        type: Object,
        required: true,
    },
    routes: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({ date: '', route_id: '', bus_type: '', search: '' }),
    },
});

const dateFilter = ref(props.filters.date || '');
const routeFilter = ref(props.filters.route_id || '');
const busTypeFilter = ref(props.filters.bus_type || '');
const searchFilter = ref(props.filters.search || '');

const routeOptions = computed(() => [
    { label: 'All Routes', value: '' },
    ...props.routes.map((r) => ({
        label: `${r.origin?.name} → ${r.destination?.name}`,
        value: r.id,
    })),
]);

const busTypeOptions = [
    { label: 'All Bus Types', value: '' },
    { label: 'AC Coach', value: 'ac' },
    { label: 'Non-AC Coach', value: 'non_ac' },
    { label: 'Sleeper', value: 'sleeper' },
    { label: 'Double Decker', value: 'double_decker' },
];

const columns = [
    { key: 'route', label: 'Route' },
    { key: 'bus', label: 'Coach' },
    { key: 'departure_at', label: 'Departure' },
    { key: 'seats', label: 'Available / Total', align: 'right', numeric: true },
    { key: 'base_fare', label: 'Fare (৳)', align: 'right', numeric: true },
    { key: 'status', label: 'Status' },
    { key: 'actions', label: 'POS', align: 'right' },
];

const applyFilters = () => {
    router.get(
        '/counter/trips',
        {
            date: dateFilter.value || undefined,
            route_id: routeFilter.value || undefined,
            bus_type: busTypeFilter.value || undefined,
            search: searchFilter.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

const clearFilters = () => {
    dateFilter.value = '';
    routeFilter.value = '';
    busTypeFilter.value = '';
    searchFilter.value = '';
    applyFilters();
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
    <Head title="Counter Trips" />

    <div class="space-y-6">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Counter POS — Select Trip</h1>
            <p class="text-sm text-slate-500 mt-0.5">Filter by date, route, or coach type to issue cash tickets.</p>
        </div>

        <Card :padded="false">
            <div class="grid grid-cols-1 gap-3 border-b border-slate-200 p-4 sm:grid-cols-2 lg:grid-cols-5">
                <Input
                    v-model="searchFilter"
                    placeholder="Search coach name..."
                    @keyup.enter="applyFilters"
                />
                <DatePicker
                    v-model="dateFilter"
                    placeholder="All Dates"
                    clearable
                    @update:model-value="applyFilters"
                />
                <Select
                    v-model="routeFilter"
                    :options="routeOptions"
                    @update:model-value="applyFilters"
                />
                <Select
                    v-model="busTypeFilter"
                    :options="busTypeOptions"
                    @update:model-value="applyFilters"
                />
                <div class="flex gap-2">
                    <Button variant="primary" class="flex-1" @click="applyFilters">Filter</Button>
                    <Button variant="outline" @click="clearFilters">Reset</Button>
                </div>
            </div>

            <DataTable :columns="columns" :rows="trips.data || []" empty-text="No trips match your filters.">
                <template #cell-route="{ row }">
                    <span class="font-medium text-slate-900">
                        {{ row.route?.origin?.name }} → {{ row.route?.destination?.name }}
                    </span>
                </template>
                <template #cell-bus="{ row }">
                    <div>
                        <p class="font-medium text-slate-900">{{ row.bus?.name }}</p>
                        <p class="text-xs text-slate-500">{{ row.bus?.bus_type?.toUpperCase() }}</p>
                    </div>
                </template>
                <template #cell-departure_at="{ value }">
                    <span class="tabular-nums">{{ formatDateTime(value) }}</span>
                </template>
                <template #cell-seats="{ row }">
                    <span class="tabular-nums">{{ row.available_seats_count }} / {{ row.bus?.total_seats ?? 0 }}</span>
                </template>
                <template #cell-base_fare="{ value }">
                    <span class="tabular-nums">৳ {{ value }}</span>
                </template>
                <template #cell-status="{ value }">
                    <Badge variant="info">{{ value }}</Badge>
                </template>
                <template #cell-actions="{ row }">
                    <Link :href="`/counter/trips/${row.id}/sell`">
                        <Button size="sm">Open POS</Button>
                    </Link>
                </template>
            </DataTable>
            <div v-if="trips.last_page > 1" class="px-4 pb-4">
                <Pagination :paginator="trips" />
            </div>
        </Card>
    </div>
</template>
