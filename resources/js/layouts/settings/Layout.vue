<script setup>
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();

const navItems = [
    { title: 'Profile', href: '/settings/profile' },
    { title: 'Password & Security', href: '/settings/security' },
];

const isActive = (href) => page.url.startsWith(href);
</script>

<template>
    <div class="space-y-6">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Account Settings</h1>
            <p class="text-sm text-slate-500 mt-0.5">Manage your profile information and password.</p>
        </div>

        <div class="flex gap-2 border-b border-slate-200 pb-3">
            <Link
                v-for="item in navItems"
                :key="item.href"
                :href="item.href"
                :class="[
                    'rounded-lg px-3.5 py-2 text-sm font-medium transition-colors',
                    isActive(item.href)
                        ? 'bg-[#BE123C] text-white'
                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900',
                ]"
            >
                {{ item.title }}
            </Link>
        </div>

        <div class="max-w-2xl">
            <slot />
        </div>
    </div>
</template>
