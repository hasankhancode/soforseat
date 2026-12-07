<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowRight, Bus, CalendarCheck, Clock, Coins, MapPin, Ticket } from '@lucide/vue';
import { Badge, Button, Card, DataTable, EmptyState } from '@/components/common';

defineProps({
    stats: {
        type: Object,
        required: true,
    },
    nextTrip: {
        type: Object,
        default: null,
    },
    popularRoutes: {
        type: Array,
        default: () => [],
    },
    recentBookings: {
        type: Array,
        default: () => [],
    },
});

const statusVariant = {
    confirmed: 'success',
    pending: 'warning',
    cancelled: 'danger',
    expired: 'neutral',
};

const columns = [
    { key: 'pnr', label: 'PNR' },
    { key: 'route', label: 'Journey' },
    { key: 'seats', label: 'Seats' },
    { key: 'departure', label: 'Departure' },
    { key: 'amount', label: 'Fare', align: 'right', numeric: true },
    { key: 'status', label: 'Status' },
    { key: 'actions', label: 'Action', align: 'right' },
];

const formatMoney = (val) => Number(val || 0).toLocaleString('en-BD');

const searchCorridor = (corridor) => {
    router.get('/trips/search', {
        from: corridor.from,
        to: corridor.to,
        date: corridor.date,
    });
};
</script>

<template>
    <Head title="Passenger Dashboard" />

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-[#BE123C]">My Travel Hub</p>
                <h1 class="mt-0.5 text-xl font-bold text-slate-900">Passenger Overview</h1>
                <p class="mt-0.5 text-sm text-slate-500">Manage your e-tickets, upcoming departures, and quick bookings.</p>
            </div>
            <Link href="/">
                <Button>Search Buses</Button>
            </Link>
        </div>

        <div
            v-if="nextTrip"
            class="overflow-hidden rounded-2xl border border-[#BE123C]/25 bg-gradient-to-r from-rose-50/90 via-white to-white p-5"
        >
            <div class="flex flex-col justify-between gap-4 md:flex-row md:items-center">
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <Badge variant="success">Next Upcoming Journey</Badge>
                        <span class="font-mono text-xs font-bold text-[#BE123C]">PNR: {{ nextTrip.pnr }}</span>
                    </div>
                    <h2 class="text-lg font-bold text-slate-900">
                        {{ nextTrip.route }} · {{ nextTrip.operator }}
                    </h2>
                    <div class="flex flex-wrap items-center gap-4 text-xs text-slate-600 tabular-nums">
                        <span class="inline-flex items-center gap-1">
                            <Bus class="h-3.5 w-3.5 text-[#BE123C]" />
                            {{ nextTrip.bus }}
                        </span>
                        <span class="inline-flex items-center gap-1">
                            <Clock class="h-3.5 w-3.5 text-[#BE123C]" />
                            {{ nextTrip.departure }}
                        </span>
                        <span class="inline-flex items-center gap-1">
                            <MapPin class="h-3.5 w-3.5 text-[#BE123C]" />
                            Boarding: {{ nextTrip.boarding_counter }}
                        </span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-4">
                    <div class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-center">
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Seats</p>
                        <p class="text-sm font-bold text-slate-900 tabular-nums">{{ nextTrip.seats }}</p>
                    </div>
                    <Link :href="`/bookings/${nextTrip.id}/ticket`">
                        <Button>View E-Ticket</Button>
                    </Link>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <Card>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium text-slate-500">Total Bookings</p>
                        <p class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">{{ stats.total_bookings }}</p>
                        <p class="mt-1 text-xs text-slate-500">All-time tickets</p>
                    </div>
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-rose-50 text-[#BE123C]">
                        <Ticket class="h-5 w-5" />
                    </span>
                </div>
            </Card>

            <Card>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium text-slate-500">Confirmed Trips</p>
                        <p class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">{{ stats.upcoming_trips }}</p>
                        <p class="mt-1 text-xs text-slate-500">Active confirmed e-tickets</p>
                    </div>
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700">
                        <CalendarCheck class="h-5 w-5" />
                    </span>
                </div>
            </Card>

            <Card>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium text-slate-500">Pending Payment</p>
                        <p class="mt-2 text-2xl font-bold text-amber-600 tabular-nums">{{ stats.pending_payments ?? 0 }}</p>
                        <p class="mt-1 text-xs text-slate-500">Awaiting checkout</p>
                    </div>
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
                        <Clock class="h-5 w-5" />
                    </span>
                </div>
            </Card>

            <Card>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium text-slate-500">Total Spent</p>
                        <p class="mt-2 text-2xl font-bold text-[#BE123C] tabular-nums">৳ {{ formatMoney(stats.total_spent) }}</p>
                        <p class="mt-1 text-xs text-slate-500">Across confirmed trips</p>
                    </div>
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-700">
                        <Coins class="h-5 w-5" />
                    </span>
                </div>
            </Card>
        </div>

        <Card v-if="popularRoutes.length > 0" title="Quick Book Popular Corridors" subtitle="Jump straight into today's live schedules">
            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-4">
                <button
                    v-for="corridor in popularRoutes"
                    :key="corridor.label"
                    type="button"
                    @click="searchCorridor(corridor)"
                    class="flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3 text-left text-sm font-semibold text-slate-800 transition-colors hover:border-[#BE123C] hover:bg-rose-50/40 hover:text-[#BE123C] cursor-pointer"
                >
                    <span>{{ corridor.label }}</span>
                    <ArrowRight class="h-4 w-4 shrink-0" />
                </button>
            </div>
        </Card>

        <Card title="Recent Tickets" :padded="false">
            <template #actions>
                <Link href="/passenger/bookings" class="text-xs font-semibold text-[#BE123C] hover:underline">
                    View all tickets
                </Link>
            </template>

            <DataTable
                v-if="recentBookings.length > 0"
                :columns="columns"
                :rows="recentBookings"
            >
                <template #cell-pnr="{ row, value }">
                    <Link
                        :href="row.status === 'pending' ? `/bookings/${row.id}/checkout` : `/bookings/${row.id}/ticket`"
                        class="font-mono font-semibold text-[#BE123C] hover:underline"
                    >
                        {{ value }}
                    </Link>
                </template>
                <template #cell-route="{ row }">
                    <div>
                        <p class="font-semibold text-slate-900">{{ row.route }}</p>
                        <p class="text-xs text-slate-500">{{ row.operator }} · {{ row.bus }}</p>
                    </div>
                </template>
                <template #cell-seats="{ value }">
                    <span class="font-medium tabular-nums">{{ value || '—' }}</span>
                </template>
                <template #cell-amount="{ value }">
                    <span class="font-semibold tabular-nums">৳ {{ formatMoney(value) }}</span>
                </template>
                <template #cell-status="{ value }">
                    <Badge :variant="statusVariant[value] || 'neutral'">{{ value }}</Badge>
                </template>
                <template #cell-actions="{ row }">
                    <Link
                        :href="row.status === 'pending' ? `/bookings/${row.id}/checkout` : `/bookings/${row.id}/ticket`"
                    >
                        <Button variant="ghost" size="sm">
                            {{ row.status === 'pending' ? 'Pay Now' : 'Ticket' }}
                        </Button>
                    </Link>
                </template>
            </DataTable>
            <div v-else class="p-5">
                <EmptyState
                    title="No tickets booked yet"
                    description="Search routes across Bangladesh to book your first seat."
                />
            </div>
        </Card>
    </div>
</template>
