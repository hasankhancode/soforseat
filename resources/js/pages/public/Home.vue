<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { ArrowRight, ChevronDown, Clock, ShieldCheck, Ticket, Wallet } from '@lucide/vue';
import { Card } from '@/components/common';
import TripSearchForm from '@/components/domain/TripSearchForm.vue';

const props = defineProps({
    locations: {
        type: Array,
        required: true,
    },
    today: {
        type: String,
        required: true,
    },
});

const heroVideos = [
    { src: '/videos/hero-hanif.mp4', label: 'Hanif Coach' },
    { src: '/videos/hero-shohag.mp4', label: 'Shohag Highway' },
];

const activeVideoIndex = ref(0);
const outgoingVideoIndex = ref(null);
const topLayerIndex = ref(0);
const videoRefs = ref([]);
let isTransitioning = false;
let fadeStartTimer = null;
let cleanupTimer = null;

const triggerCrossfade = () => {
    if (isTransitioning) return;
    isTransitioning = true;

    const prevIndex = activeVideoIndex.value;
    const nextIndex = (prevIndex + 1) % heroVideos.length;
    const nextEl = videoRefs.value[nextIndex];
    const prevEl = videoRefs.value[prevIndex];

    outgoingVideoIndex.value = prevIndex;
    topLayerIndex.value = nextIndex;

    const startFade = () => {
        fadeStartTimer = setTimeout(() => {
            activeVideoIndex.value = nextIndex;
        }, 30);

        cleanupTimer = setTimeout(() => {
            outgoingVideoIndex.value = null;
            if (prevEl) {
                prevEl.pause();
                prevEl.currentTime = 0;
            }
            isTransitioning = false;
        }, 700);
    };

    if (nextEl) {
        nextEl.muted = true;
        nextEl.play().then(startFade).catch(startFade);
    } else {
        startFade();
    }
};

const handleTimeUpdate = (idx, event) => {
    if (idx !== activeVideoIndex.value || isTransitioning) return;
    const el = event.target;
    if (el.duration && el.duration - el.currentTime <= 1.0) {
        triggerCrossfade();
    }
};

onMounted(() => {
    const firstEl = videoRefs.value[0];
    const secondEl = videoRefs.value[1];

    if (firstEl) {
        firstEl.muted = true;
        firstEl.play().catch(() => {});

        if (secondEl) {
            const preloadSecond = () => {
                secondEl.preload = 'auto';
                firstEl.removeEventListener('playing', preloadSecond);
            };
            firstEl.addEventListener('playing', preloadSecond, { once: true });
        }
    }
});

onUnmounted(() => {
    if (fadeStartTimer) clearTimeout(fadeStartTimer);
    if (cleanupTimer) clearTimeout(cleanupTimer);
});

const popularRoutes = computed(() => {
    const byName = Object.fromEntries(props.locations.map((l) => [l.name.toLowerCase(), l]));
    const corridors = [
        { from: 'Dhaka', to: 'Chattogram', distance: '242 km', duration: '5h 30m', startingFare: '680', note: 'AC · Non-AC · Sleeper' },
        { from: 'Dhaka', to: "Cox's Bazar", distance: '390 km', duration: '8h 30m', startingFare: '1,100', note: 'Business · Sleeper' },
        { from: 'Dhaka', to: 'Sylhet', distance: '240 km', duration: '5h 00m', startingFare: '580', note: 'Day & Night Coaches' },
        { from: 'Dhaka', to: 'Rajshahi', distance: '255 km', duration: '5h 45m', startingFare: '650', note: 'Frequent Departures' },
        { from: 'Dhaka', to: 'Khulna', distance: '215 km', duration: '4h 30m', startingFare: '700', note: 'Via Padma Bridge' },
        { from: 'Dhaka', to: 'Rangpur', distance: '310 km', duration: '6h 30m', startingFare: '750', note: 'AC & Chair Coach' },
    ];

    return corridors
        .map((c) => ({
            ...c,
            fromId: byName[c.from.toLowerCase()]?.id,
            toId: byName[c.to.toLowerCase()]?.id,
        }))
        .filter((c) => c.fromId && c.toId);
});

const searchCorridor = (corridor) => {
    router.get('/trips/search', {
        from: corridor.fromId,
        to: corridor.toId,
        date: props.today,
    });
};

const trendingDestinations = computed(() => {
    const byName = Object.fromEntries(props.locations.map((l) => [l.name.toLowerCase(), l]));
    const dhakaId = byName['dhaka']?.id;
    const ctgId = byName['chattogram']?.id;

    return [
        { name: 'Chattogram', subtitle: "Cox's Bazar Coast", image: '/images/destinations/chattogram.jpg', fromId: dhakaId, toId: ctgId, span: 'lg:col-span-3' },
        { name: 'Dhaka', subtitle: 'Jatiya Sangsad Bhaban', image: '/images/destinations/dhaka.jpg', fromId: ctgId, toId: dhakaId, span: 'lg:col-span-3' },
        { name: 'Rajshahi', subtitle: 'Puthia Heritage', image: '/images/destinations/rajshahi.jpg', fromId: dhakaId, toId: byName['rajshahi']?.id, span: 'lg:col-span-2' },
        { name: 'Rangpur', subtitle: 'Tajhat Palace', image: '/images/destinations/rangpur.jpg', fromId: dhakaId, toId: byName['rangpur']?.id, span: 'lg:col-span-2' },
        { name: 'Sylhet', subtitle: 'Malnichora Tea Estate', image: '/images/destinations/sylhet.jpg', fromId: dhakaId, toId: byName['sylhet']?.id, span: 'lg:col-span-2' },
    ];
});

const openDestination = (dest) => {
    if (!dest.fromId || !dest.toId) return;
    router.get('/trips/search', {
        from: dest.fromId,
        to: dest.toId,
        date: props.today,
    });
};

const openFaqIndex = ref(0);
const faqs = [
    {
        q: 'How do I book a bus ticket on SoforSeat?',
        a: 'Select your departure city, destination, and journey date in the search bar, pick a bus, choose your preferred seats on the live seat map, and complete payment via bKash, Nagad, Rocket, or cards.',
    },
    {
        q: 'How long are my selected seats held during checkout?',
        a: 'As soon as you select a seat on the seat map, it is locked exclusively for you for 10 minutes so nobody else can book it while you enter passenger details and pay.',
    },
    {
        q: 'Do I need to print my ticket before boarding?',
        a: 'No printing is required. You can show your digital E-Ticket or downloaded PDF with your PNR number at the boarding counter at least 30 minutes before departure.',
    },
    {
        q: 'Can I cancel my confirmed ticket?',
        a: 'Yes. Confirmed online tickets can be cancelled from your My Tickets dashboard up to 2 hours before the scheduled departure time.',
    },
    {
        q: 'Are ticket prices the same as counter fares?',
        a: 'Yes, SoforSeat displays official operator fares with zero hidden charges.',
    },
];
</script>

<template>
    <Head title="Book Bus Tickets">
        <link rel="preload" as="image" href="/images/hero-poster.jpg" />
    </Head>

    <section class="relative min-h-[540px] lg:min-h-[600px] flex flex-col justify-end bg-slate-950">
        <div class="absolute inset-0 overflow-hidden">
            <video
                v-for="(video, idx) in heroVideos"
                :key="video.src"
                ref="videoRefs"
                :src="video.src"
                :poster="idx === 0 ? '/images/hero-poster.jpg' : undefined"
                muted
                playsinline
                :preload="idx === 0 ? 'auto' : 'metadata'"
                @timeupdate="handleTimeUpdate(idx, $event)"
                @ended="idx === activeVideoIndex && triggerCrossfade()"
                :style="{
                    zIndex: topLayerIndex === idx ? 2 : 1,
                    opacity: activeVideoIndex === idx || outgoingVideoIndex === idx ? 1 : 0,
                    transition: topLayerIndex === idx ? 'opacity 500ms cubic-bezier(0.4, 0, 0.2, 1)' : 'none',
                }"
                class="absolute inset-0 h-full w-full object-cover will-change-[opacity]"
            />
            <div class="pointer-events-none absolute inset-x-0 top-0 z-10 h-32 bg-white/65 backdrop-blur-xl [mask-image:linear-gradient(to_bottom,black_25%,rgba(0,0,0,0.65)_60%,transparent_100%)]" />
            <div class="pointer-events-none absolute inset-x-0 bottom-0 z-10 h-24 bg-white/25 backdrop-blur-md [mask-image:linear-gradient(to_top,black_15%,transparent_100%)]" />
        </div>

        <div class="relative z-20 mx-auto w-full max-w-5xl px-4 pb-10 pt-24 sm:px-6 lg:pb-12">
            <div class="rounded-2xl border border-slate-200/80 bg-white p-4 sm:p-5">
                <TripSearchForm :locations="locations" :initial-date="today" />

                <div v-if="popularRoutes.length > 0" class="mt-3.5 flex flex-wrap items-center gap-2 pt-1">
                    <span class="text-xs font-medium text-slate-500">Trending Searches:</span>
                    <button
                        v-for="corridor in popularRoutes"
                        :key="`${corridor.from}-${corridor.to}`"
                        type="button"
                        @click="searchCorridor(corridor)"
                        class="rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-700 hover:border-[#BE123C] hover:text-[#BE123C] transition-colors cursor-pointer"
                    >
                        {{ corridor.from }} → {{ corridor.to }}
                    </button>
                </div>
            </div>
        </div>
    </section>

    <section class="border-b border-slate-200 bg-white">
        <div class="mx-auto grid max-w-6xl grid-cols-1 divide-y divide-slate-200 px-4 sm:grid-cols-3 sm:divide-x sm:divide-y-0 sm:px-6">
            <div class="flex items-start gap-3.5 py-6 sm:pr-6">
                <Ticket class="h-5 w-5 text-[#BE123C] shrink-0 mt-0.5" />
                <div>
                    <p class="text-sm font-semibold text-slate-900">Exact Seat Selection</p>
                    <p class="mt-0.5 text-xs text-slate-600">Live seat availability synced directly with counter desks.</p>
                </div>
            </div>
            <div class="flex items-start gap-3.5 py-6 sm:px-6">
                <Wallet class="h-5 w-5 text-[#BE123C] shrink-0 mt-0.5" />
                <div>
                    <p class="text-sm font-semibold text-slate-900">bKash, Nagad & Cards</p>
                    <p class="mt-0.5 text-xs text-slate-600">Official counter fares with zero hidden charges.</p>
                </div>
            </div>
            <div class="flex items-start gap-3.5 py-6 sm:pl-6">
                <ShieldCheck class="h-5 w-5 text-[#BE123C] shrink-0 mt-0.5" />
                <div>
                    <p class="text-sm font-semibold text-slate-900">Instant Verified PNR</p>
                    <p class="mt-0.5 text-xs text-slate-600">Board directly with your digital e-ticket on mobile.</p>
                </div>
            </div>
        </div>
    </section>

    <section v-if="popularRoutes.length > 0" class="mx-auto max-w-6xl px-4 py-12 sm:px-6">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-2">
            <div>
                <h2 class="text-xl font-semibold tracking-tight text-slate-900">Popular Highway Corridors</h2>
                <p class="mt-1 text-sm text-slate-500">Quick-check today's departures across major Bangladesh routes.</p>
            </div>
            <span class="text-xs font-medium text-slate-500 tabular-nums">Departing {{ today }}</span>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <button
                v-for="corridor in popularRoutes"
                :key="`${corridor.from}-${corridor.to}-card`"
                type="button"
                @click="searchCorridor(corridor)"
                class="group rounded-xl border border-slate-200 bg-white p-5 text-left transition-colors hover:border-[#BE123C] cursor-pointer"
            >
                <div class="flex items-center justify-between gap-3">
                    <p class="text-base font-semibold text-slate-900 group-hover:text-[#BE123C] transition-colors">
                        {{ corridor.from }} <span class="text-slate-400 font-normal mx-1">→</span> {{ corridor.to }}
                    </p>
                    <ArrowRight class="h-4 w-4 shrink-0 text-slate-400 transition-transform group-hover:translate-x-0.5 group-hover:text-[#BE123C]" />
                </div>

                <div class="mt-3 flex items-center gap-4 text-xs text-slate-500 tabular-nums">
                    <span class="inline-flex items-center gap-1.5">
                        <Clock class="h-3.5 w-3.5 text-slate-400" />
                        {{ corridor.duration }}
                    </span>
                    <span>·</span>
                    <span>{{ corridor.distance }}</span>
                </div>

                <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3">
                    <span class="text-xs text-slate-500">{{ corridor.note }}</span>
                    <span class="text-sm font-semibold text-slate-900 tabular-nums">
                        From <span class="text-[#BE123C]">৳ {{ corridor.startingFare }}</span>
                    </span>
                </div>
            </button>
        </div>
    </section>

    <section class="border-t border-slate-200 bg-white py-12">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <h2 class="text-center text-2xl font-bold tracking-tight text-slate-900">
                Discover Trending Destinations
            </h2>

            <div class="mt-7 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-6">
                <button
                    v-for="dest in trendingDestinations"
                    :key="dest.name"
                    type="button"
                    @click="openDestination(dest)"
                    :class="[
                        'group relative h-52 sm:h-56 overflow-hidden rounded-xl border border-slate-200 bg-slate-100 text-left cursor-pointer',
                        dest.span,
                    ]"
                >
                    <img
                        :src="dest.image"
                        :alt="`${dest.name}, Bangladesh`"
                        loading="lazy"
                        decoding="async"
                        class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                    />
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-slate-950/15 to-transparent" />
                    <div class="absolute bottom-3.5 left-4 right-4 flex items-end justify-between gap-2">
                        <div>
                            <p class="text-[11px] font-medium uppercase tracking-wider text-white/80">{{ dest.subtitle }}</p>
                            <span class="text-lg font-bold tracking-tight text-white">
                                {{ dest.name }}
                            </span>
                        </div>
                        <ArrowRight class="h-4 w-4 text-white/80 opacity-0 -translate-x-1 transition-all duration-200 group-hover:opacity-100 group-hover:translate-x-0" />
                    </div>
                </button>
            </div>
        </div>
    </section>

    <section class="border-t border-slate-200 bg-slate-50/70 py-14">
        <div class="mx-auto grid max-w-6xl grid-cols-1 gap-8 px-4 sm:px-6 lg:grid-cols-12 lg:gap-12">
            <div class="lg:col-span-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-[#BE123C]">Help &amp; Support</p>
                <h2 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Frequently Asked Questions</h2>
                <p class="mt-2 text-sm leading-relaxed text-slate-600">
                    Clear answers on seat holds, digital e-tickets, boarding counters, and cancellations across Bangladesh.
                </p>

                <div class="mt-6 rounded-xl border border-slate-200 bg-white p-4">
                    <p class="text-xs font-semibold text-slate-900">Already booked your seat?</p>
                    <p class="mt-1 text-xs leading-relaxed text-slate-500">
                        View your PNR, download your PDF e-ticket, or manage your trip anytime.
                    </p>
                    <button
                        type="button"
                        @click="router.get('/my-tickets')"
                        class="mt-3 inline-flex items-center gap-1.5 text-xs font-semibold text-[#BE123C] hover:text-[#9F1239] cursor-pointer"
                    >
                        Go to My Tickets
                        <ArrowRight class="h-3.5 w-3.5" />
                    </button>
                </div>
            </div>

            <div class="space-y-3 lg:col-span-8">
                <div
                    v-for="(item, idx) in faqs"
                    :key="item.q"
                    :class="[
                        'overflow-hidden rounded-xl border bg-white transition-colors',
                        openFaqIndex === idx ? 'border-[#BE123C]/50 ring-1 ring-[#BE123C]/10' : 'border-slate-200 hover:border-slate-300',
                    ]"
                >
                    <button
                        type="button"
                        @click="openFaqIndex = openFaqIndex === idx ? -1 : idx"
                        class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left cursor-pointer"
                    >
                        <div class="flex items-center gap-3.5">
                            <span
                                :class="[
                                    'inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md text-[11px] font-bold tabular-nums transition-colors',
                                    openFaqIndex === idx ? 'bg-[#BE123C] text-white' : 'bg-slate-100 text-slate-500',
                                ]"
                            >
                                0{{ idx + 1 }}
                            </span>
                            <span class="text-sm font-semibold text-slate-900">{{ item.q }}</span>
                        </div>
                        <span
                            :class="[
                                'inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full border transition-colors',
                                openFaqIndex === idx ? 'border-[#BE123C]/30 bg-rose-50 text-[#BE123C]' : 'border-slate-200 bg-slate-50 text-slate-400',
                            ]"
                        >
                            <ChevronDown
                                :class="[
                                    'h-4 w-4 transition-transform duration-200',
                                    openFaqIndex === idx ? 'rotate-180' : '',
                                ]"
                            />
                        </span>
                    </button>
                    <div
                        v-if="openFaqIndex === idx"
                        class="border-t border-slate-100 bg-slate-50/40 px-5 py-4 pl-[3.75rem] text-sm leading-relaxed text-slate-600"
                    >
                        {{ item.a }}
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
