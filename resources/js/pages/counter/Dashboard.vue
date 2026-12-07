<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { Armchair, Banknote, CalendarRange, MapPin, Printer, Ticket } from '@lucide/vue';
import { Badge, Button, Card, DataTable, EmptyState } from '@/components/common';

defineProps({
    stats: {
        type: Object,
        required: true,
    },
    departures: {
        type: Array,
        default: () => [],
    },
    recentSales: {
        type: Array,
        default: () => [],
    },
});

const columns = [
    { key: 'route', label: 'Route' },
    { key: 'bus', label: 'Coach' },
    { key: 'departure_at', label: 'Departure' },
    { key: 'seats', label: 'Seat Availability', align: 'right', numeric: true },
    { key: 'base_fare', label: 'Fare (৳)', align: 'right', numeric: true },
    { key: 'actions', label: 'POS', align: 'right' },
];

const formatDateTime = (val) => {
    if (!val) return '—';
    return new Date(val).toLocaleString('en-BD', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
};

const formatMoney = (val) => Number(val || 0).toLocaleString('en-BD');
</script>

<template>
    <Head title="Counter Desk" />

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span v-if="stats.operator_name" class="text-xs font-semibold uppercase tracking-wider text-[#BE123C]">
                        {{ stats.operator_name }}
                    </span>
                    <span
                        v-if="stats.counter_location"
                        class="inline-flex items-center gap-1 rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600"
                    >
                        <MapPin class="h-3 w-3 text-[#BE123C]" />
                        {{ stats.counter_location }}
                    </span>
                </div>
                <h1 class="mt-0.5 text-xl font-bold text-slate-900">{{ stats.counter_name || 'Counter Desk' }}</h1>
                <p class="mt-0.5 text-sm text-slate-500">Issue walk-in tickets, track daily cash collection, and monitor live seat availability.</p>
            </div>
            <Link href="/counter/trips">
                <Button>Open Trip POS</Button>
            </Link>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <Card>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium text-slate-500">Tickets Issued Today</p>
                        <p class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">{{ stats.today_tickets }}</p>
                        <p class="mt-1 text-xs text-slate-500">Confirmed counter slips</p>
                    </div>
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-rose-50 text-[#BE123C]">
                        <Ticket class="h-5 w-5" />
                    </span>
                </div>
            </Card>

            <Card>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium text-slate-500">Cash Collected Today</p>
                        <p class="mt-2 text-2xl font-bold text-[#BE123C] tabular-nums">৳ {{ formatMoney(stats.today_cash) }}</p>
                        <p class="mt-1 text-xs text-slate-500">Drawer balance</p>
                    </div>
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700">
                        <Banknote class="h-5 w-5" />
                    </span>
                </div>
            </Card>

            <Card>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium text-slate-500">Seats Sold Today</p>
                        <p class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">{{ stats.today_seats ?? 0 }}</p>
                        <p class="mt-1 text-xs text-slate-500">Across all coaches</p>
                    </div>
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-sky-50 text-sky-700">
                        <Armchair class="h-5 w-5" />
                    </span>
                </div>
            </Card>

            <Card>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium text-slate-500">Last 7 Days Cash</p>
                        <p class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">৳ {{ formatMoney(stats.week_cash) }}</p>
                        <p class="mt-1 text-xs text-slate-500 tabular-nums">{{ stats.week_tickets ?? 0 }} tickets this week</p>
                    </div>
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-700">
                        <CalendarRange class="h-5 w-5" />
                    </span>
                </div>
            </Card>
        </div>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
            <Card title="Upcoming Departures" subtitle="Jump straight into seat selling" :padded="false" class="xl:col-span-8">
                <template v-if="departures.length > 0">
                    <div class="divide-y divide-slate-200 md:hidden">
                        <div
                            v-for="row in departures"
                            :key="row.id"
                            class="space-y-3 p-4"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-sm font-semibold text-slate-900">
                                        {{ row.route?.origin?.name }} → {{ row.route?.destination?.name }}
                                    </p>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        {{ row.bus?.name }} · {{ row.bus?.bus_type?.toUpperCase() }}
                                    </p>
                                </div>
                                <span class="text-sm font-bold text-[#BE123C] tabular-nums">
                                    ৳ {{ formatMoney(row.base_fare) }}
                                </span>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600 tabular-nums">
                                <span>{{ formatDateTime(row.departure_at) }}</span>
                                <span class="font-semibold">
                                    <span class="text-[#BE123C]">{{ row.available_seats_count }}</span> / {{ row.bus?.total_seats ?? 0 }} seats left
                                </span>
                            </div>

                            <Link :href="`/counter/trips/${row.id}/sell`" class="block">
                                <Button size="sm" full-width>Sell Ticket</Button>
                            </Link>
                        </div>
                    </div>

                    <div class="hidden md:block">
                        <DataTable :columns="columns" :rows="departures">
                            <template #cell-route="{ row }">
                                <span class="font-semibold text-slate-900">
                                    {{ row.route?.origin?.name }} → {{ row.route?.destination?.name }}
                                </span>
                            </template>
                            <template #cell-bus="{ row }">
                                <div>
                                    <p class="font-medium text-slate-900">{{ row.bus?.name }}</p>
                                    <Badge variant="neutral" class="mt-0.5">{{ row.bus?.bus_type?.toUpperCase() }}</Badge>
                                </div>
                            </template>
                            <template #cell-departure_at="{ value }">
                                <span class="tabular-nums">{{ formatDateTime(value) }}</span>
                            </template>
                            <template #cell-seats="{ row }">
                                <span class="font-semibold tabular-nums">
                                    <span class="text-[#BE123C]">{{ row.available_seats_count }}</span> / {{ row.bus?.total_seats ?? 0 }}
                                </span>
                            </template>
                            <template #cell-base_fare="{ value }">
                                <span class="font-semibold tabular-nums">৳ {{ formatMoney(value) }}</span>
                            </template>
                            <template #cell-actions="{ row }">
                                <Link :href="`/counter/trips/${row.id}/sell`">
                                    <Button size="sm">Sell Ticket</Button>
                                </Link>
                            </template>
                        </DataTable>
                    </div>
                </template>
                <div v-else class="p-5">
                    <EmptyState
                        title="No departures scheduled"
                        description="Scheduled trips for your operator will appear here."
                    />
                </div>
            </Card>

            <Card title="My Recent Issued Tickets" subtitle="Latest walk-in sales" class="xl:col-span-4">
                <div v-if="recentSales.length > 0" class="space-y-3">
                    <div
                        v-for="sale in recentSales"
                        :key="sale.id"
                        class="rounded-xl border border-slate-200 bg-slate-50/50 p-3"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-xs font-bold text-[#BE123C]">{{ sale.pnr }}</span>
                            <span class="text-xs font-bold text-slate-900 tabular-nums">৳ {{ formatMoney(sale.total_amount) }}</span>
                        </div>
                        <p class="mt-1 text-xs font-semibold text-slate-900">{{ sale.passenger_name }}</p>
                        <p class="text-[11px] text-slate-500">{{ sale.route }} · Seats: {{ sale.seats }}</p>
                        <div class="mt-2 flex items-center justify-between border-t border-slate-200/70 pt-2">
                            <span class="text-[10px] text-slate-400 tabular-nums">{{ sale.issued_at }}</span>
                            <Link
                                :href="`/bookings/${sale.id}/ticket`"
                                class="inline-flex items-center gap-1 text-xs font-semibold text-[#BE123C] hover:underline"
                            >
                                <Printer class="h-3 w-3" />
                                Print Slip
                            </Link>
                        </div>
                    </div>
                </div>
                <p v-else class="py-8 text-center text-sm text-slate-500">
                    No walk-in tickets issued yet.
                </p>
            </Card>
        </div>
    </div>
</template>
