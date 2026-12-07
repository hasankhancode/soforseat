<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { PhoneCall } from '@lucide/vue';
import { BrandLogo, Button } from '@/components/common';

const page = usePage();
const user = computed(() => page.props.auth?.user);
const isHome = computed(() => page.component === 'public/Home');
const isSearchPage = computed(() => page.component === 'public/Trips/Index');
const isHeroOverlay = computed(() => isHome.value || isSearchPage.value);
const isScrolled = ref(false);

const handleScroll = () => {
    isScrolled.value = window.scrollY > 24;
};

onMounted(() => {
    handleScroll();
    window.addEventListener('scroll', handleScroll, { passive: true });
});

onUnmounted(() => {
    window.removeEventListener('scroll', handleScroll);
});

const useTransparentHeader = computed(() => isHeroOverlay.value && !isScrolled.value);
const useLightNavText = computed(() => isSearchPage.value && !isScrolled.value);

const paymentMethods = [
    { name: 'bKash', src: '/images/payments/bkash.svg' },
    { name: 'Nagad', src: '/images/payments/nagad.svg' },
    { name: 'Rocket', src: '/images/payments/rocket.svg' },
    { name: 'Visa', src: '/images/payments/visa.svg' },
    { name: 'MasterCard', src: '/images/payments/mastercard.svg' },
];
</script>

<template>
    <div class="min-h-screen flex flex-col bg-[#F8FAFC] text-slate-900 print:min-h-0 print:bg-white">
        <header
            :class="[
                'z-30 w-full transition-all duration-200 print:hidden',
                isHeroOverlay ? 'fixed top-0 left-0 right-0' : 'sticky top-0',
                useTransparentHeader
                    ? 'border-b border-transparent bg-transparent'
                    : 'border-b border-slate-200/70 bg-white/80 backdrop-blur-md',
            ]"
        >
            <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
                <div class="flex items-center gap-8">
                    <Link href="/">
                        <div v-if="useLightNavText" class="inline-flex items-center gap-2.5 select-none">
                            <img src="/images/logo.svg?v=5" alt="SoforSeat" class="h-9 w-9 shrink-0 object-contain" />
                            <span class="text-xl font-bold tracking-tight text-white">
                                Sofor<span class="text-rose-400">Seat</span>
                            </span>
                        </div>
                        <BrandLogo v-else variant="cover" size-class="h-9 w-9" />
                    </Link>

                    <nav class="hidden sm:flex items-center gap-6 text-sm font-medium">
                        <Link
                            href="/"
                            :class="useLightNavText ? 'text-white/95 hover:text-white' : 'text-slate-800 hover:text-[#BE123C]'"
                            class="transition-colors"
                        >
                            Home
                        </Link>
                        <Link
                            v-if="user"
                            href="/dashboard"
                            :class="useLightNavText ? 'text-white/90 hover:text-white' : 'text-slate-700 hover:text-[#BE123C]'"
                            class="transition-colors"
                        >
                            My Trips
                        </Link>
                    </nav>
                </div>

                <div class="flex items-center gap-3">
                    <a
                        href="tel:09610000111"
                        :class="[
                            'hidden md:inline-flex items-center gap-1.5 text-xs font-medium tabular-nums transition-colors',
                            useLightNavText ? 'text-white/90 hover:text-white' : 'text-slate-600 hover:text-[#BE123C]',
                        ]"
                    >
                        <PhoneCall class="h-3.5 w-3.5" />
                        <span>Call to book</span>
                        <span :class="useLightNavText ? 'font-bold text-white' : 'font-bold text-slate-900'">09610-000111</span>
                    </a>

                    <template v-if="user">
                        <Link href="/dashboard">
                            <Button size="sm" :variant="useLightNavText ? 'outline' : 'primary'">
                                {{ user.name }}
                            </Button>
                        </Link>
                    </template>
                    <template v-else>
                        <Link
                            href="/login"
                            :class="[
                                'rounded-lg px-3.5 py-2 text-sm font-medium transition-colors',
                                useLightNavText ? 'text-white hover:bg-white/15' : 'text-slate-800 hover:bg-white/60',
                            ]"
                        >
                            Sign in
                        </Link>
                        <Link href="/register">
                            <Button size="sm">Create account</Button>
                        </Link>
                    </template>
                </div>
            </div>
        </header>

        <main class="flex-1">
            <slot />
        </main>

        <footer class="border-t border-slate-200 bg-white print:hidden">
            <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
                <div class="grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="space-y-3">
                        <Link href="/" class="inline-block">
                            <BrandLogo variant="cover" size-class="h-8 w-8" />
                        </Link>
                        <p class="text-xs leading-relaxed text-slate-500">
                            Bangladesh's intercity bus ticketing platform. Choose your seat online and board with an instant PNR.
                        </p>
                    </div>

                    <div>
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-900">Quick Links</h3>
                        <ul class="mt-3 space-y-2 text-sm text-slate-600">
                            <li>
                                <Link href="/" class="hover:text-[#BE123C] transition-colors">Search Buses</Link>
                            </li>
                            <li>
                                <Link href="/login" class="hover:text-[#BE123C] transition-colors">Sign In</Link>
                            </li>
                            <li>
                                <Link href="/register" class="hover:text-[#BE123C] transition-colors">Create Account</Link>
                            </li>
                            <li v-if="user">
                                <Link href="/dashboard" class="hover:text-[#BE123C] transition-colors">My Dashboard</Link>
                            </li>
                        </ul>
                    </div>

                    <div>
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-900">Top Routes</h3>
                        <ul class="mt-3 space-y-2 text-sm text-slate-600">
                            <li>Dhaka → Chattogram</li>
                            <li>Dhaka → Cox's Bazar</li>
                            <li>Dhaka → Sylhet</li>
                            <li>Dhaka → Rajshahi</li>
                        </ul>
                    </div>

                    <div>
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-900">Accepted Payments</h3>
                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <span
                                v-for="method in paymentMethods"
                                :key="method.name"
                                class="inline-flex h-9 items-center justify-center rounded-md border border-slate-200 bg-white px-2.5"
                                :title="method.name"
                            >
                                <img
                                    :src="method.src"
                                    :alt="method.name"
                                    class="h-5 w-auto max-w-[64px] object-contain"
                                />
                            </span>
                        </div>
                        <p class="mt-3 text-xs text-slate-500">Secured by SSLCommerz</p>
                    </div>
                </div>

                <div class="mt-8 flex flex-col gap-2 border-t border-slate-100 pt-6 text-xs text-slate-500 sm:flex-row sm:items-center sm:justify-between">
                    <p>© {{ new Date().getFullYear() }} SoforSeat. All rights reserved.</p>
                    <p>Bangladesh Intercity Bus Ticketing</p>
                </div>
            </div>
        </footer>
    </div>
</template>
