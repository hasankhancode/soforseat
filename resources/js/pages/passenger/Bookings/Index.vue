<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Ticket, XCircle } from '@lucide/vue';
import {
    AlertBanner,
    Badge,
    Button,
    Card,
    DataTable,
    EmptyState,
    Pagination,
    Select,
} from '@/components/common';

const props = defineProps({
    bookings: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({ status: '' }),
    },
});

const statusFilter = ref(props.filters.status || '');
const cancelError = ref('');

const statusOptions = [
    { label: 'All Bookings', value: '' },
    { label: 'Confirmed', value: 'confirmed' },
    { label: 'Pending Payment', value: 'pending' },
    { label: 'Cancelled', value: 'cancelled' },
    { label: 'Expired', value: 'expired' },
];

const statusVariant = {
    confirmed: 'success',
    pending: 'warning',
    cancelled: 'danger',
    expired: 'neutral',
};

const columns = [
    { key: 'pnr', label: 'PNR' },
    { key: 'trip', label: 'Operator & Route' },
    { key: 'departure', label: 'Departure' },
    { key: 'seats', label: 'Seats' },
    { key: 'total_amount', label: 'Fare (৳)', align: 'right', numeric: true },
    { key: 'status', label: 'Status' },
    { key: 'actions', label: 'Actions', align: 'right' },
];

const applyFilter = () => {
    router.get(
        '/passenger/bookings',
        { status: statusFilter.value || undefined },
        { preserveState: true, replace: true },
    );
};

const cancelBooking = (row) => {
    cancelError.value = '';
    if (!confirm(`Cancel booking ${row.pnr}? Your seats will be released.`)) return;

    router.post(`/passenger/bookings/${row.id}/cancel`, {}, {
        onError: (errors) => {
            cancelError.value = errors.booking || 'Unable to cancel this booking.';
        },
    });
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
    <Head title="My Tickets" />

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-900">My Tickets</h1>
                <p class="text-sm text-slate-500 mt-0.5">View e-tickets, complete pending payments, or cancel eligible bookings.</p>
            </div>
            <div class="w-48">
                <Select
                    v-model="statusFilter"
                    :options="statusOptions"
                    @update:model-value="applyFilter"
                />
            </div>
        </div>

        <AlertBanner v-if="cancelError" variant="danger" :message="cancelError" />

        <Card :padded="false">
            <DataTable v-if="(bookings.data || []).length > 0" :columns="columns" :rows="bookings.data || []">
                <template #cell-pnr="{ row, value }">
                    <Link
                        :href="row.status === 'pending' ? `/bookings/${row.id}/checkout` : `/bookings/${row.id}/ticket`"
                        class="font-mono font-semibold text-[#BE123C] hover:underline"
                    >
                        {{ value }}
                    </Link>
                </template>

                <template #cell-trip="{ row }">
                    <div>
                        <p class="font-medium text-slate-900">{{ row.trip?.operator?.name }}</p>
                        <p class="text-xs text-slate-500">
                            {{ row.trip?.route?.origin?.name }} → {{ row.trip?.route?.destination?.name }}
                        </p>
                    </div>
                </template>

                <template #cell-departure="{ row }">
                    <span class="tabular-nums">{{ formatDateTime(row.trip?.departure_at) }}</span>
                </template>

                <template #cell-seats="{ row }">
                    <span class="font-medium tabular-nums">
                        {{ row.seats?.map((s) => s.seat_number).join(', ') }}
                    </span>
                </template>

                <template #cell-total_amount="{ value }">
                    <span class="tabular-nums">৳ {{ value }}</span>
                </template>

                <template #cell-status="{ value }">
                    <Badge :variant="statusVariant[value] || 'neutral'">{{ value }}</Badge>
                </template>

                <template #cell-actions="{ row }">
                    <div class="inline-flex items-center gap-1.5">
                        <Link v-if="row.status === 'pending'" :href="`/bookings/${row.id}/checkout`">
                            <Button size="sm">Pay Now</Button>
                        </Link>
                        <Link v-else :href="`/bookings/${row.id}/ticket`">
                            <Button variant="outline" size="sm">
                                <Ticket class="h-3.5 w-3.5" />
                                View Details
                            </Button>
                        </Link>
                        <Button
                            v-if="row.status === 'pending' || row.status === 'confirmed'"
                            variant="ghost"
                            size="sm"
                            @click="cancelBooking(row)"
                        >
                            <XCircle class="h-3.5 w-3.5 text-red-600" />
                            Cancel
                        </Button>
                    </div>
                </template>
            </DataTable>

            <div v-else class="p-5">
                <EmptyState
                    title="No bookings found"
                    description="Search buses to book your next trip."
                >
                    <template #action>
                        <Link href="/">
                            <Button>Search Buses</Button>
                        </Link>
                    </template>
                </EmptyState>
            </div>

            <div v-if="bookings.last_page > 1" class="px-4 pb-4">
                <Pagination :paginator="bookings" />
            </div>
        </Card>
    </div>
</template>
