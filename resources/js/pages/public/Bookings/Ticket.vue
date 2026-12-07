<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { CheckCircle2, Clock, Download, MapPin, Phone, Printer } from '@lucide/vue';
import { Badge, BrandLogo, Button, Card } from '@/components/common';

const props = defineProps({
    booking: {
        type: Object,
        required: true,
    },
});

const printTicket = () => {
    window.print();
};

const formatDateTime = (val) => {
    if (!val) return '—';
    return new Date(val).toLocaleString('en-BD', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
};

const formatTimeOnly = (val) => {
    if (!val) return '—';
    return new Date(val).toLocaleTimeString('en-BD', {
        hour: '2-digit',
        minute: '2-digit',
    });
};

const boardingTime = computed(() =>
    props.booking.boarding_stop?.stop_time || props.booking.trip?.departure_at,
);

const reportingTime = computed(() => {
    if (!boardingTime.value) return '—';
    const d = new Date(boardingTime.value);
    d.setMinutes(d.getMinutes() - 30);
    return d.toLocaleString('en-BD', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
});
</script>

<template>
    <Head :title="`E-Ticket — ${booking.pnr}`" />

    <div class="mx-auto max-w-3xl space-y-6 px-4 py-8 sm:px-6 print:py-0 print:px-0">
        <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
            <div class="flex items-center gap-2 text-emerald-700">
                <CheckCircle2 class="h-5 w-5" />
                <span class="text-sm font-semibold">Ticket Details</span>
            </div>

            <div class="flex items-center gap-2">
                <a :href="`/bookings/${booking.id}/ticket/pdf`">
                    <Button variant="outline" size="sm">
                        <Download class="h-4 w-4" />
                        Download PDF
                    </Button>
                </a>
                <Button variant="outline" size="sm" @click="printTicket">
                    <Printer class="h-4 w-4" />
                    Print Ticket
                </Button>
                <Link href="/dashboard">
                    <Button size="sm">My Trips</Button>
                </Link>
            </div>
        </div>

        <Card>
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-5">
                <BrandLogo variant="cover" size-class="h-8 w-8" />
                <div class="text-right">
                    <p class="text-xs text-slate-500">PNR Number</p>
                    <p class="font-mono text-lg font-bold text-slate-900">{{ booking.pnr }}</p>
                </div>
            </div>

            <div class="mt-5 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900 flex items-start gap-2.5">
                <Clock class="h-4 w-4 shrink-0 mt-0.5 text-amber-700" />
                <div>
                    <span class="font-semibold">Counter Reporting Time:</span>
                    Please arrive at the boarding counter by
                    <strong class="tabular-nums">{{ reportingTime }}</strong>
                    (30 minutes before departure).
                </div>
            </div>

            <dl class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2 text-sm">
                <div>
                    <dt class="text-slate-500">Passenger</dt>
                    <dd class="mt-1 font-semibold text-slate-900">{{ booking.passenger_name }}</dd>
                    <dd class="text-xs text-slate-500 tabular-nums">{{ booking.passenger_phone }}</dd>
                </div>

                <div>
                    <dt class="text-slate-500">Operator & Coach</dt>
                    <dd class="mt-1 font-semibold text-slate-900">{{ booking.trip?.operator?.name }}</dd>
                    <dd class="text-xs text-slate-500">
                        {{ booking.trip?.bus?.name }} ({{ booking.trip?.bus?.bus_type?.toUpperCase() }})
                    </dd>
                    <dd v-if="booking.trip?.operator?.phone" class="mt-0.5 inline-flex items-center gap-1 text-xs text-slate-500 tabular-nums">
                        <Phone class="h-3 w-3" />
                        Helpline: {{ booking.trip.operator.phone }}
                    </dd>
                </div>

                <div>
                    <dt class="text-slate-500">Route & Departure</dt>
                    <dd class="mt-1 font-medium text-slate-900">
                        {{ booking.trip?.route?.origin?.name }} → {{ booking.trip?.route?.destination?.name }}
                    </dd>
                    <dd class="text-xs text-slate-600 tabular-nums mt-0.5">
                        Departs: {{ formatDateTime(booking.trip?.departure_at) }}
                    </dd>
                    <dd class="text-xs text-slate-500 tabular-nums">
                        Est. Arrival: {{ formatDateTime(booking.trip?.arrival_at) }}
                    </dd>
                </div>

                <div>
                    <dt class="text-slate-500">Seats</dt>
                    <dd class="mt-1 text-base font-bold text-[#BE123C] tabular-nums">
                        {{ booking.seats?.map((s) => s.seat_number).join(', ') }}
                    </dd>
                </div>

                <div class="rounded-lg border border-slate-200 bg-slate-50 p-3.5">
                    <dt class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <MapPin class="h-3.5 w-3.5 text-[#BE123C]" />
                        Boarding Point (Where to Board)
                    </dt>
                    <dd class="mt-1.5 font-semibold text-slate-900">
                        {{ booking.boarding_stop?.counter?.name || `${booking.trip?.route?.origin?.name} Counter` }}
                    </dd>
                    <dd v-if="booking.boarding_stop?.counter?.address" class="text-xs text-slate-600 mt-0.5">
                        {{ booking.boarding_stop.counter.address }}
                    </dd>
                    <dd class="text-xs font-medium text-slate-700 tabular-nums mt-1">
                        Bus Time: {{ formatTimeOnly(boardingTime) }}
                    </dd>
                </div>

                <div class="rounded-lg border border-slate-200 bg-slate-50 p-3.5">
                    <dt class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <MapPin class="h-3.5 w-3.5 text-slate-500" />
                        Dropping Point (Where to Drop)
                    </dt>
                    <dd class="mt-1.5 font-semibold text-slate-900">
                        {{ booking.dropping_stop?.counter?.name || `${booking.trip?.route?.destination?.name} Counter` }}
                    </dd>
                    <dd v-if="booking.dropping_stop?.counter?.address" class="text-xs text-slate-600 mt-0.5">
                        {{ booking.dropping_stop.counter.address }}
                    </dd>
                    <dd class="text-xs font-medium text-slate-700 tabular-nums mt-1">
                        Est. Drop: {{ formatTimeOnly(booking.dropping_stop?.stop_time || booking.trip?.arrival_at) }}
                    </dd>
                </div>
            </dl>

            <div class="mt-6 flex items-center justify-between border-t border-slate-200 pt-4 text-sm">
                <div class="flex items-center gap-2">
                    <Badge :variant="booking.status === 'confirmed' ? 'success' : booking.status === 'cancelled' ? 'danger' : 'warning'">
                        {{ booking.status }}
                    </Badge>
                    <span v-if="booking.payments?.[0]?.card_type" class="text-xs text-slate-500">
                        Paid via {{ booking.payments[0].card_type }}
                    </span>
                </div>
                <p class="text-base font-bold text-slate-900 tabular-nums">
                    Total Paid: ৳ {{ booking.total_amount }}
                </p>
            </div>
        </Card>
    </div>
</template>
