<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    Activity,
    Building2,
    Bus,
    Coins,
    MapPin,
    Percent,
    Ticket,
    Users,
} from '@lucide/vue';
import { Badge, Button, Card, DataTable } from '@/components/common';

const props = defineProps({
    stats: {
        type: Object,
        required: true,
    },
    settlements: {
        type: Array,
        default: () => [],
    },
    recentBookings: {
        type: Array,
        default: () => [],
    },
    dailyTrend: {
        type: Array,
        default: () => [],
    },
});

const columns = [
    { key: 'name', label: 'Operator' },
    { key: 'status', label: 'Status' },
    { key: 'confirmed_count', label: 'Tickets', align: 'right', numeric: true },
    { key: 'gross_sales', label: 'Gross Sales (৳)', align: 'right', numeric: true },
    { key: 'commission_rate', label: 'Rate (%)', align: 'right', numeric: true },
    { key: 'platform_commission', label: 'Commission (৳)', align: 'right', numeric: true },
    { key: 'net_payable', label: 'Net Payable (৳)', align: 'right', numeric: true },
];

const bookingColumns = [
    { key: 'pnr', label: 'PNR' },
    { key: 'operator', label: 'Operator' },
    { key: 'route', label: 'Route' },
    { key: 'seats', label: 'Seats' },
    { key: 'source', label: 'Channel' },
    { key: 'total_amount', label: 'Fare (৳)', align: 'right', numeric: true },
];

const statusVariant = {
    approved: 'success',
    pending: 'warning',
    suspended: 'danger',
};

const maxRevenue = computed(() =>
    Math.max(1, ...props.dailyTrend.map((d) => Number(d.revenue || 0))),
);

const onlineShare = computed(() => {
    const total = Number(props.stats.gross_volume || 0);
    if (total <= 0) return 0;
    return Math.round((Number(props.stats.online_volume || 0) / total) * 100);
});

const counterShare = computed(() => {
    const total = Number(props.stats.gross_volume || 0);
    if (total <= 0) return 0;
    return 100 - onlineShare.value;
});

const formatMoney = (val) => Number(val || 0).toLocaleString('en-BD');
</script>

<template>
    <Head title="Admin Overview" />

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-[#BE123C]">Platform Control</p>
                <h1 class="mt-0.5 text-xl font-bold text-slate-900">Admin Overview &amp; Settlements</h1>
                <p class="mt-0.5 text-sm text-slate-500">
                    Global ticket volume, operator commissions, fleet inventory, and 7-day revenue trend.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <Link href="/admin/locations">
                    <Button variant="outline" size="sm">Locations</Button>
                </Link>
                <Link href="/admin/users">
                    <Button variant="outline" size="sm">Users</Button>
                </Link>
                <Link href="/admin/operators">
                    <Button size="sm">Manage Operators</Button>
                </Link>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <Card>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium text-slate-500">Gross Ticket Volume</p>
                        <p class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">৳ {{ formatMoney(stats.gross_volume) }}</p>
                        <p class="mt-1 text-xs text-slate-500 tabular-nums">
                            {{ formatMoney(stats.total_tickets) }} tickets · {{ stats.today_tickets }} today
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
                        <p class="text-xs font-medium text-slate-500">Platform Commission</p>
                        <p class="mt-2 text-2xl font-bold text-[#BE123C] tabular-nums">৳ {{ formatMoney(stats.total_commission) }}</p>
                        <p class="mt-1 text-xs text-slate-500 tabular-nums">
                            From ৳ {{ formatMoney(stats.online_volume) }} online sales
                        </p>
                    </div>
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700">
                        <Percent class="h-5 w-5" />
                    </span>
                </div>
            </Card>

            <Card>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium text-slate-500">Operators</p>
                        <p class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">{{ stats.operators }}</p>
                        <p class="mt-1 text-xs text-slate-500 tabular-nums">
                            <span :class="stats.pending_operators > 0 ? 'font-semibold text-amber-700' : ''">
                                {{ stats.pending_operators }} pending
                            </span>
                            · {{ stats.buses }} buses · {{ stats.routes }} routes
                        </p>
                    </div>
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-700">
                        <Building2 class="h-5 w-5" />
                    </span>
                </div>
            </Card>

            <Card>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium text-slate-500">Network &amp; Users</p>
                        <p class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">{{ formatMoney(stats.upcoming_trips) }}</p>
                        <p class="mt-1 text-xs text-slate-500 tabular-nums">
                            Scheduled trips · {{ stats.users }} users · {{ stats.locations }} hubs
                        </p>
                    </div>
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-sky-50 text-sky-700">
                        <Activity class="h-5 w-5" />
                    </span>
                </div>
            </Card>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <Card title="7-Day Platform Revenue" subtitle="Confirmed ticket sales across all operators" class="lg:col-span-7">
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

            <Card title="Channel Mix &amp; Platform Health" subtitle="Online SSLCommerz vs Counter Cash" class="lg:col-span-5">
                <div class="space-y-5">
                    <div>
                        <div class="flex items-center justify-between text-xs font-medium">
                            <span class="text-slate-600">Online Bookings ({{ onlineShare }}%)</span>
                            <span class="font-bold text-slate-900 tabular-nums">৳ {{ formatMoney(stats.online_volume) }}</span>
                        </div>
                        <div class="mt-1.5 h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-[#BE123C]" :style="{ width: `${onlineShare}%` }" />
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between text-xs font-medium">
                            <span class="text-slate-600">Counter Cash POS ({{ counterShare }}%)</span>
                            <span class="font-bold text-slate-900 tabular-nums">৳ {{ formatMoney(stats.counter_volume) }}</span>
                        </div>
                        <div class="mt-1.5 h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-slate-700" :style="{ width: `${counterShare}%` }" />
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-2.5 border-t border-slate-100 pt-4">
                        <div class="rounded-lg border border-slate-200 bg-slate-50/70 p-2.5 text-center">
                            <Bus class="mx-auto h-4 w-4 text-slate-500" />
                            <p class="mt-1 text-base font-bold text-slate-900 tabular-nums">{{ stats.buses }}</p>
                            <p class="text-[11px] text-slate-500">Buses</p>
                        </div>
                        <div class="rounded-lg border border-slate-200 bg-slate-50/70 p-2.5 text-center">
                            <MapPin class="mx-auto h-4 w-4 text-slate-500" />
                            <p class="mt-1 text-base font-bold text-slate-900 tabular-nums">{{ stats.locations }}</p>
                            <p class="text-[11px] text-slate-500">Districts</p>
                        </div>
                        <div class="rounded-lg border border-slate-200 bg-slate-50/70 p-2.5 text-center">
                            <Users class="mx-auto h-4 w-4 text-slate-500" />
                            <p class="mt-1 text-base font-bold text-slate-900 tabular-nums">{{ stats.users }}</p>
                            <p class="text-[11px] text-slate-500">Users</p>
                        </div>
                    </div>
                </div>
            </Card>
        </div>

        <Card title="Operator Settlement Summary" subtitle="Commission and net payable breakdown per operator" :padded="false">
            <DataTable :columns="columns" :rows="settlements" empty-text="No operators found.">
                <template #cell-name="{ value }">
                    <span class="font-semibold text-slate-900">{{ value }}</span>
                </template>
                <template #cell-status="{ value }">
                    <Badge :variant="statusVariant[value] || 'neutral'">{{ value }}</Badge>
                </template>
                <template #cell-gross_sales="{ value }">
                    <span class="tabular-nums">৳ {{ formatMoney(value) }}</span>
                </template>
                <template #cell-commission_rate="{ value }">
                    <span class="tabular-nums">{{ value }}%</span>
                </template>
                <template #cell-platform_commission="{ value }">
                    <span class="font-medium text-[#BE123C] tabular-nums">৳ {{ formatMoney(value) }}</span>
                </template>
                <template #cell-net_payable="{ value }">
                    <span class="font-bold text-slate-900 tabular-nums">৳ {{ formatMoney(value) }}</span>
                </template>
            </DataTable>
        </Card>

        <Card title="Recent Confirmed Platform Bookings" :padded="false">
            <DataTable :columns="bookingColumns" :rows="recentBookings" empty-text="No confirmed bookings yet.">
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
