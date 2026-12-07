<script setup>
import { computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { ArrowLeftRight, Calendar, MapPin, Search } from '@lucide/vue';
import { DatePicker, SearchableSelect } from '@/components/common';

const props = defineProps({
    locations: {
        type: Array,
        required: true,
    },
    initialFrom: {
        type: [Number, String],
        default: '',
    },
    initialTo: {
        type: [Number, String],
        default: '',
    },
    initialDate: {
        type: String,
        default: '',
    },
});

const today = new Date().toISOString().slice(0, 10);

const form = useForm({
    from: props.initialFrom || '',
    to: props.initialTo || '',
    date: props.initialDate || today,
});

const locationOptions = computed(() =>
    props.locations.map((loc) => ({
        label: loc.name,
        value: loc.id,
    })),
);

const swapLocations = () => {
    const prevFrom = form.from;
    form.from = form.to;
    form.to = prevFrom;
};

const submit = () => {
    if (!form.from || !form.to || !form.date) return;
    form.get('/trips/search');
};
</script>

<template>
    <form @submit.prevent="submit" class="space-y-2">
        <div class="grid grid-cols-1 divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white lg:grid-cols-12 lg:divide-x lg:divide-y-0">
            <div class="relative flex items-center gap-3 px-4 py-3 lg:col-span-4">
                <MapPin class="h-4 w-4 shrink-0 text-slate-400" />
                <div class="min-w-0 flex-1">
                    <span class="block text-[11px] font-medium text-slate-500">Depart From</span>
                    <SearchableSelect
                        v-model="form.from"
                        :options="locationOptions"
                        placeholder="Select city"
                        search-placeholder="Search departure city..."
                        bare
                    />
                </div>

                <button
                    type="button"
                    @click="swapLocations"
                    class="hidden lg:flex absolute -right-4 top-1/2 z-10 h-8 w-8 -translate-y-1/2 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 hover:border-[#BE123C] hover:text-[#BE123C] transition-colors cursor-pointer"
                    title="Swap cities"
                >
                    <ArrowLeftRight class="h-3.5 w-3.5" />
                </button>
            </div>

            <div class="flex items-center gap-3 px-4 py-3 lg:col-span-4 lg:pl-6">
                <MapPin class="h-4 w-4 shrink-0 text-slate-400" />
                <div class="min-w-0 flex-1">
                    <span class="block text-[11px] font-medium text-slate-500">Going To</span>
                    <SearchableSelect
                        v-model="form.to"
                        :options="locationOptions"
                        placeholder="Select city"
                        search-placeholder="Search destination city..."
                        bare
                    />
                </div>
            </div>

            <div class="flex items-center gap-3 px-4 py-3 lg:col-span-3">
                <Calendar class="h-4 w-4 shrink-0 text-slate-400" />
                <div class="min-w-0 flex-1">
                    <span class="block text-[11px] font-medium text-slate-500">Journey Date</span>
                    <DatePicker
                        v-model="form.date"
                        :min="today"
                        bare
                    />
                </div>
            </div>

            <div class="p-2 lg:col-span-1 flex items-center justify-center">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="flex h-12 w-full items-center justify-center gap-2 rounded-lg bg-[#BE123C] text-white hover:bg-[#9F1239] disabled:opacity-50 transition-colors cursor-pointer"
                    aria-label="Search buses"
                >
                    <Search class="h-5 w-5" />
                    <span class="text-sm font-semibold lg:hidden">Search Buses</span>
                </button>
            </div>
        </div>

        <div v-if="form.errors.from || form.errors.to || form.errors.date" class="flex flex-wrap gap-3 text-xs text-red-600 px-1">
            <span v-if="form.errors.from">{{ form.errors.from }}</span>
            <span v-if="form.errors.to">{{ form.errors.to }}</span>
            <span v-if="form.errors.date">{{ form.errors.date }}</span>
        </div>
    </form>
</template>
