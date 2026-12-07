<script setup>
import { Link } from '@inertiajs/vue3';
import { BrandLogo } from '@/components/common';
</script>

<template>
    <div class="min-h-screen bg-[#F8FAFC] flex flex-col justify-center px-4 py-10 sm:px-6">
        <div class="mx-auto w-full max-w-md space-y-6">
            <div class="flex justify-center">
                <Link href="/" class="inline-flex items-center">
                    <BrandLogo variant="cover" size-class="h-10 w-10" />
                </Link>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-6 sm:p-7">
                <slot />
            </div>
        </div>
    </div>
</template>
