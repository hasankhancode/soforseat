<script setup>
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    Building2,
    Bus,
    LayoutDashboard,
    LogOut,
    MapPin,
    Menu,
    Route as RouteIcon,
    Search,
    Settings,
    Ticket,
    Users,
    X,
} from '@lucide/vue';
import { Badge, BrandLogo, Button } from '@/components/common';

const page = usePage();
const user = computed(() => page.props.auth?.user);
const mobileOpen = ref(false);

const navByRole = {
    passenger: [
        { label: 'Overview', href: '/passenger/dashboard', icon: LayoutDashboard },
        { label: 'Search Buses', href: '/', icon: Search },
        { label: 'My Tickets', href: '/passenger/bookings', icon: Ticket },
    ],
    counter_master: [
        { label: 'Counter Desk', href: '/counter/dashboard', icon: LayoutDashboard },
        { label: 'Sell Ticket', href: '/counter/trips', icon: Ticket },
    ],
    operator_admin: [
        { label: 'Overview', href: '/operator/dashboard', icon: LayoutDashboard },
        { label: 'Counters', href: '/operator/counters', icon: MapPin },
        { label: 'Buses', href: '/operator/buses', icon: Bus },
        { label: 'Routes', href: '/operator/routes', icon: RouteIcon },
        { label: 'Trips', href: '/operator/trips', icon: Ticket },
        { label: 'Counter Staff', href: '/operator/staff', icon: Users },
    ],
    super_admin: [
        { label: 'Overview', href: '/admin/dashboard', icon: LayoutDashboard },
        { label: 'Locations', href: '/admin/locations', icon: MapPin },
        { label: 'Operators', href: '/admin/operators', icon: Building2 },
        { label: 'Users', href: '/admin/users', icon: Users },
    ],
};

const navItems = computed(() => navByRole[user.value?.role] || navByRole.passenger);

const isActive = (href) => page.url === href;

const logout = () => {
    router.post('/logout');
};
</script>

<template>
    <div class="min-h-screen bg-[#F8FAFC] text-slate-900">
        <!-- Mobile Header -->
        <header class="sticky top-0 z-30 flex h-14 items-center justify-between border-b border-slate-200 bg-white px-4 lg:hidden">
            <Link :href="user?.role ? `/${user.role === 'super_admin' ? 'admin' : user.role.split('_')[0]}/dashboard` : '/'">
                <BrandLogo variant="cover" size-class="h-8 w-8" />
            </Link>
            <button
                type="button"
                class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-50"
                @click="mobileOpen = !mobileOpen"
                aria-label="Toggle navigation"
            >
                <X v-if="mobileOpen" class="h-5 w-5" />
                <Menu v-else class="h-5 w-5" />
            </button>
        </header>

        <!-- Mobile Drawer -->
        <div
            v-if="mobileOpen"
            class="fixed inset-0 z-40 bg-slate-900/30 lg:hidden"
            @click="mobileOpen = false"
        />
        <aside
            :class="[
                'fixed inset-y-0 left-0 z-50 flex w-64 flex-col border-r border-slate-200 bg-white transition-transform duration-200 lg:translate-x-0',
                mobileOpen ? 'translate-x-0' : '-translate-x-full',
            ]"
        >
            <div class="flex h-16 items-center border-b border-slate-200 px-5">
                <Link href="/dashboard" @click="mobileOpen = false">
                    <BrandLogo variant="cover" size-class="h-8 w-8" />
                </Link>
            </div>

            <nav class="flex-1 space-y-1 p-3 overflow-y-auto">
                <Link
                    v-for="item in navItems"
                    :key="item.label"
                    :href="item.href"
                    @click="mobileOpen = false"
                    :class="[
                        'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                        isActive(item.href)
                            ? 'bg-slate-100 text-slate-900'
                            : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900',
                    ]"
                >
                    <component :is="item.icon" class="h-4 w-4 shrink-0 text-slate-500" />
                    <span>{{ item.label }}</span>
                </Link>
            </nav>

            <div class="border-t border-slate-200 p-4 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium text-slate-900">{{ user?.name }}</p>
                        <p class="truncate text-xs text-slate-500 tabular-nums">{{ user?.phone || user?.email }}</p>
                    </div>
                    <Badge variant="neutral">{{ user?.role_label }}</Badge>
                </div>

                <div class="flex items-center gap-2">
                    <Link
                        href="/settings/profile"
                        @click="mobileOpen = false"
                        class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50"
                    >
                        <Settings class="h-3.5 w-3.5" />
                        Settings
                    </Link>
                    <Button variant="outline" size="sm" @click="logout">
                        <LogOut class="h-3.5 w-3.5" />
                        Logout
                    </Button>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <div class="lg:pl-64">
            <main class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-8">
                <slot />
            </main>
        </div>
    </div>
</template>
