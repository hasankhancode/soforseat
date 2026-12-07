<script setup>
defineProps({
    variant: {
        type: String,
        default: 'cover',
    },
    sizeClass: {
        type: String,
        default: 'h-9 w-9',
    },
});
</script>

<template>
    <div class="inline-flex items-center gap-2.5 select-none">
        <img
            src="/images/logo.svg?v=5"
            alt="SoforSeat"
            :class="['shrink-0 object-contain', sizeClass]"
        />
        <span
            v-if="variant === 'cover'"
            class="text-xl font-bold tracking-tight text-slate-900"
        >
            Sofor<span class="text-[#BE123C]">Seat</span>
        </span>
    </div>
</template>
