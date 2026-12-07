<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { BrandLogo, Button } from '@/components/common';

const props = defineProps({
    status: {
        type: Number,
        required: true,
    },
});

const copy = computed(() => {
    if (props.status === 403) {
        return {
            title: 'Access Denied',
            description: 'You do not have permission to view this page.',
        };
    }
    if (props.status === 404) {
        return {
            title: 'Page Not Found',
            description: 'The page or trip you requested could not be found.',
        };
    }
    return {
        title: 'Something Went Wrong',
        description: 'Please try again in a moment.',
    };
});
</script>

<template>
    <Head :title="`${status} — ${copy.title}`" />

    <div class="min-h-screen bg-[#F8FAFC] flex flex-col items-center justify-center px-4 text-center">
        <Link href="/" class="mb-8">
            <BrandLogo variant="cover" size-class="h-10 w-10" />
        </Link>

        <div class="max-w-md rounded-xl border border-slate-200 bg-white p-8">
            <p class="text-sm font-bold text-[#BE123C] tabular-nums">{{ status }}</p>
            <h1 class="mt-2 text-2xl font-semibold text-slate-900">{{ copy.title }}</h1>
            <p class="mt-2 text-sm text-slate-600">{{ copy.description }}</p>

            <div class="mt-6 flex justify-center gap-3">
                <Link href="/">
                    <Button>Back to Home</Button>
                </Link>
                <Link href="/dashboard">
                    <Button variant="outline">Dashboard</Button>
                </Link>
            </div>
        </div>
    </div>
</template>
