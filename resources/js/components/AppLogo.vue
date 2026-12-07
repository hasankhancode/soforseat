<script setup>
import { usePage } from '@inertiajs/vue3';
import { BrandLogo } from '@/components/common';

const name = usePage().props.name;
</script>

<template>
    <BrandLogo variant="mark" size-class="h-8 w-8" />
    <div class="ml-1 grid flex-1 text-left text-sm">
        <span class="mb-0.5 truncate leading-tight font-semibold">{{ name }}</span>
    </div>
</template>
