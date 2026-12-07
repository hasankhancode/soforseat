<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { Bus, Coins, Gauge, Route, Ticket, Wallet } from '@lucide/vue';
import { Badge, Button, Card, DataTable } from '@/components/common';

const props = defineProps({
    stats: {
        type: Object,
        required: true,
    },
    recentBookings: {
        type: Array,
        default: () => [],
    },
    upcomingTrips: {
        type: Array,
        default: () => [],
    },
    dailyTrend: {
        type: Array,
        default: () => [],
    },
});

const columns = [
    { key: 'pnr', label: 'PNR' },
    { key: 'passenger_name', label: 'Passenger' },
    { key: 'route', label: 'Route' },
    { key: 'seats', label: 'Seats' },
    { key: 'source', label: 'Channel' },
    { key: 'total_amount', label: 'Fare (৳)', align: 'right', numeric: true },
];

const maxRevenue = computed(() =>
    Math.max(1, ...props.dailyTrend.map((d) => Number(d.revenue || 0))),
);

const formatMoney = (val) => Number(val || 0).toLocaleString('en-BD');

const tripFillPercent = (trip) => {
    const total = Number(trip.total_seats || 0);
    if (total <= 0) return 0;
    const booked = Math.max(0, total - Number(trip.available_seats || 0));
    return Math.round((booked / total) * 100);
};
</script>

<template>
    <Head title="Operator Portal" />

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-[#BE123C]">{{ stats.operator_name }}</p>
                <h1 class="mt-0.5 text-xl font-bold text-slate-900">Operator Overview &amp; Revenue</h1>
                <p class="mt-0.5 text-sm text-slate-500">
                    Fleet occupancy, online vs counter sales, net payout, and upcoming departures.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <Link href="/operator/buses">
                    <Button variant="outline" size="sm">Manage Fleet</Button>
                </Link>
                <Link href="/operator/staff">
                    <Button variant="outline" size="sm">Staff</Button>
                </Link>
                <Link href="/operator/trips">
                    <Button size="sm">Schedule Trip</Button>
                </Link>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <Card>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium text-slate-500">Gross Ticket Sales</p>
                        <p class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">৳ {{ formatMoney(stats.gross_sales) }}</p>
                        <p class="mt-1 text-xs text-slate-500 tabular-nums">
                            Online ৳ {{ formatMoney(stats.online_sales) }} · Cash ৳ {{ formatMoney(stats.counter_sales) }}
                        </p>
                    </div>
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-rose-50 text-[#BE123C]">
                        <Coins class="h-5 w-5" />
                    </span>
                </div>
            </Card>

            <Card>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium text-slate-500">Net Payout</p>
                        <p class="mt-2 text-2xl font-bold text-[#BE123C] tabular-nums">৳ {{ formatMoney(stats.net_payout) }}</p>
                        <p class="mt-1 text-xs text-slate-500 tabular-nums">
                            Platform fee ({{ stats.commission_rate }}%): ৳ {{ formatMoney(stats.commission_amount) }}
                        </p>
                    </div>
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700">
                        <Wallet class="h-5 w-5" />
                    </span>
                </div>
            </Card>

            <Card>
                <div class="flex items-start justify-between gap-3">
                    <div class="flex-1">
                        <p class="text-xs font-medium text-slate-500">Seat Occupancy</p>
                        <p class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">{{ stats.occupancy }}%</p>
                        <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-[#BE123C]" :style="{ width: `${Math.min(100, stats.occupancy)}%` }" />
                        </div>
                    </div>
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-sky-50 text-sky-700">
                        <Gauge class="h-5 w-5" />
                    </span>
                </div>
            </Card>

            <Card>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium text-slate-500">Fleet &amp; Operations</p>
                        <p class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">
                            {{ stats.buses }} / {{ stats.routes }}
                        </p>
                        <p class="mt-1 text-xs text-slate-500 tabular-nums">
                            {{ stats.today_trips }} today · {{ stats.counters }} counters · {{ stats.staff }} staff
                        </p>
                    </div>
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-700">
                        <Bus class="h-5 w-5" />
                    </span>
                </div>
            </Card>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <Card title="7-Day Sales Trend" subtitle="Daily confirmed ticket revenue" class="lg:col-span-6">
                <div class="mt-2 grid grid-cols-7 items-end gap-2.5 pt-4">
                    <div
                        v-for="day in dailyTrend"
                        :key="day.date"
                        class="flex flex-col items-center gap-1.5"
                    >
                        <span class="text-[11px] font-semibold text-slate-700 tabular-nums">
                            {{ day.revenue > 0 ? `৳${formatMoney(day.revenue)}` : '—' }}
                        </span>
                        <div class="flex h-36 w-full items-end rounded-lg bg-slate-100/80 p-1">
                            <div
                                class="w-full rounded-md bg-[#BE123C] transition-all"
                                :style="{
                                    height: day.revenue > 0 ? `${Math.max(12, Math.round((day.revenue / maxRevenue) * 100))}%` : '4%',
                                    opacity: day.revenue > 0 ? 1 : 0.25,
                                }"
                            />
                        </div>
                        <div class="text-center">
                            <p class="text-xs font-semibold text-slate-800">{{ day.label }}</p>
                            <p class="text-[10px] text-slate-400 tabular-nums">{{ day.tickets }} tkt</p>
                        </div>
                    </div>
                </div>
            </Card>

            <Card title="Upcoming Departures" subtitle="Next scheduled trips & seat fill" class="lg:col-span-6">
                <div v-if="upcomingTrips.length > 0" class="space-y-3">
                    <div
                        v-for="trip in upcomingTrips"
                        :key="trip.id"
                        class="rounded-xl border border-slate-200 bg-slate-50/50 p-3"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <Route class="h-4 w-4 text-[#BE123C]" />
                                <span class="text-sm font-semibold text-slate-900">{{ trip.route }}</span>
                            </div>
                            <span class="text-xs font-bold text-[#BE123C] tabular-nums">৳ {{ formatMoney(trip.base_fare) }}</span>
                        </div>
                        <div class="mt-1 flex items-center justify-between text-xs text-slate-500">
                            <span>{{ trip.bus }}</span>
                            <span class="tabular-nums">{{ trip.departure }}</span>
                        </div>
                        <div class="mt-2.5 flex items-center gap-3">
                            <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-200">
                                <div class="h-full rounded-full bg-emerald-600" :style="{ width: `${tripFillPercent(trip)}%` }" />
                            </div>
                            <span class="text-[11px] font-semibold text-slate-700 tabular-nums">
                                {{ trip.available_seats }} / {{ trip.total_seats }} left
                            </span>
                        </div>
                    </div>
                </div>
                <p v-else class="py-8 text-center text-sm text-slate-500">No upcoming departures scheduled.</p>
            </Card>
        </div>

        <Card title="Recent Confirmed Bookings" :padded="false">
            <DataTable :columns="columns" :rows="recentBookings" empty-text="No confirmed bookings yet.">
                <template #cell-pnr="{ value }">
                    <span class="inline-flex items-center gap-1 font-mono font-semibold text-slate-900">
                        <Ticket class="h-3.5 w-3.5 text-[#BE123C]" />
                        {{ value }}
                    </span>
                </template>
                <template #cell-seats="{ value }">
                    <span class="font-medium tabular-nums">{{ value }}</span>
                </template>
                <template #cell-source="{ value }">
                    <Badge :variant="value === 'counter' ? 'info' : 'success'">{{ value }}</Badge>
                </template>
                <template #cell-total_amount="{ value }">
                    <span class="font-semibold tabular-nums">৳ {{ formatMoney(value) }}</span>
                </template>
            </DataTable>
        </Card>
    </div>
</template>
