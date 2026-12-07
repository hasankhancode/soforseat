<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Clock, ShieldCheck } from '@lucide/vue';
import { AlertBanner, Badge, Button, Card, Input, Select } from '@/components/common';

const props = defineProps({
    booking: {
        type: Object,
        required: true,
    },
    paymentError: {
        type: String,
        default: '',
    },
});

const remainingSeconds = ref(0);
let timer = null;

const updateCountdown = () => {
    if (!props.booking.expires_at) {
        remainingSeconds.value = 0;
        return;
    }
    const diff = Math.floor((new Date(props.booking.expires_at).getTime() - Date.now()) / 1000);
    remainingSeconds.value = Math.max(0, diff);
};

onMounted(() => {
    updateCountdown();
    timer = setInterval(updateCountdown, 1000);
});

onUnmounted(() => {
    if (timer) clearInterval(timer);
});

const formattedCountdown = computed(() => {
    const mins = Math.floor(remainingSeconds.value / 60);
    const secs = remainingSeconds.value % 60;
    return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
});

const genderOptions = [
    { label: 'Male', value: 'male' },
    { label: 'Female', value: 'female' },
    { label: 'Other', value: 'other' },
];

const form = useForm({
    passenger_name: props.booking.passenger_name || '',
    passenger_phone: props.booking.passenger_phone || '',
    passenger_email: props.booking.passenger_email || '',
    passenger_gender: props.booking.passenger_gender || 'male',
});

const submit = () => {
    form.post(`/bookings/${props.booking.id}/pay`);
};
</script>

<template>
    <Head :title="`Checkout — ${booking.pnr}`" />

    <div class="mx-auto max-w-5xl space-y-6 px-4 py-8 sm:px-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-900">Complete Your Booking</h1>
                <p class="text-sm text-slate-500 mt-0.5">
                    PNR: <span class="font-mono font-semibold text-slate-900">{{ booking.pnr }}</span>
                </p>
            </div>
            <Badge v-if="booking.status === 'pending'" variant="warning">
                <Clock class="mr-1 h-3.5 w-3.5" />
                Expires in {{ formattedCountdown }}
            </Badge>
            <Badge v-else-if="booking.status === 'confirmed'" variant="success">Confirmed</Badge>
            <Badge v-else variant="danger">{{ booking.status }}</Badge>
        </div>

        <AlertBanner
            v-if="paymentError || form.errors.payment"
            variant="danger"
            :message="paymentError || form.errors.payment"
        />

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <div class="lg:col-span-7">
                <Card title="Passenger Details" subtitle="Ticket & PNR updates will be sent to this number.">
                    <form @submit.prevent="submit" class="space-y-4">
                        <Input
                            v-model="form.passenger_name"
                            label="Passenger Full Name"
                            placeholder="e.g. Hasan Mahmud"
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
                            <Input
                                v-model="form.passenger_email"
                                type="email"
                                label="Email (Optional)"
                                placeholder="you@example.com"
                                :error="form.errors.passenger_email"
                            />
                            <Select
                                v-model="form.passenger_gender"
                                label="Gender"
                                :options="genderOptions"
                                :error="form.errors.passenger_gender"
                            />
                        </div>

                        <div class="pt-2">
                            <Button
                                v-if="booking.status === 'pending' && remainingSeconds > 0"
                                type="submit"
                                full-width
                                size="lg"
                                :loading="form.processing"
                            >
                                Pay ৳ {{ booking.total_amount }} via SSLCommerz
                            </Button>
                            <Link v-else-if="booking.status === 'confirmed'" :href="`/bookings/${booking.id}/ticket`">
                                <Button full-width size="lg">View E-Ticket</Button>
                            </Link>
                            <Link v-else href="/">
                                <Button variant="outline" full-width>Hold Expired · Search Again</Button>
                            </Link>
                        </div>

                        <p class="flex items-center justify-center gap-1.5 text-xs text-slate-500">
                            <ShieldCheck class="h-4 w-4 text-emerald-700" />
                            Pay securely with bKash, Nagad, Rocket, VISA, or MasterCard
                        </p>
                    </form>
                </Card>
            </div>

            <div class="lg:col-span-5">
                <Card title="Fare Summary">
                    <dl class="space-y-3 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-slate-500">Operator</dt>
                            <dd class="font-medium text-slate-900">{{ booking.trip?.operator?.name }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-slate-500">Route</dt>
                            <dd class="font-medium text-slate-900">
                                {{ booking.trip?.route?.origin?.name }} → {{ booking.trip?.route?.destination?.name }}
                            </dd>
                        </div>
                        <div v-if="booking.boarding_stop?.counter" class="flex justify-between">
                            <dt class="text-slate-500">Boarding</dt>
                            <dd class="font-medium text-slate-900">{{ booking.boarding_stop.counter.name }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-slate-500">Seats</dt>
                            <dd class="font-semibold text-slate-900 tabular-nums">
                                {{ booking.seats?.map((s) => s.seat_number).join(', ') }}
                            </dd>
                        </div>
                        <div class="flex justify-between border-t border-slate-200 pt-3">
                            <dt class="font-semibold text-slate-900">Total Payable</dt>
                            <dd class="text-lg font-bold text-[#BE123C] tabular-nums">
                                ৳ {{ booking.total_amount }}
                            </dd>
                        </div>
                    </dl>
                </Card>
            </div>
        </div>
    </div>
</template>
