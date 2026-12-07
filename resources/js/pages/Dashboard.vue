<script setup>
import { computed } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { LogOut } from '@lucide/vue';
import { Badge, BrandLogo, Button, Card } from '@/components/common';

const page = usePage();
const user = computed(() => page.props.auth?.user);

const logout = () => {
    router.post('/logout');
};
</script>

<template>
    <Head title="Dashboard" />

    <div class="min-h-screen bg-[#F8FAFC]">
        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
                <div class="flex items-center">
                    <BrandLogo variant="cover" size-class="h-9 w-9" />
                </div>

                <div class="flex items-center gap-3">
                    <Badge variant="info">{{ user?.role_label || 'Passenger' }}</Badge>
                    <Button variant="outline" size="sm" @click="logout">
                        <LogOut class="h-4 w-4" />
                        Logout
                    </Button>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
            <Card title="Account Overview" subtitle="You are signed in with a secure server-side session.">
                <dl class="grid grid-cols-1 gap-4 sm:grid-cols-3 text-sm">
                    <div>
                        <dt class="text-slate-500">Full Name</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ user?.name }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Mobile Number</dt>
                        <dd class="mt-1 font-medium text-slate-900 tabular-nums">{{ user?.phone || '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Email</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ user?.email || '—' }}</dd>
                    </div>
                </dl>
            </Card>
        </main>
    </div>
</template>
