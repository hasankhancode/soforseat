<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import {
    AlertBanner,
    Badge,
    Button,
    Card,
    DataTable,
    Input,
    Modal,
    Pagination,
    Select,
} from '@/components/common';

const props = defineProps({
    routes: {
        type: Object,
        required: true,
    },
    locations: {
        type: Array,
        required: true,
    },
});

const locationOptions = computed(() =>
    props.locations.map((loc) => ({
        label: `${loc.name} (${loc.division})`,
        value: loc.id,
    })),
);

const columns = [
    { key: 'route', label: 'Route' },
    { key: 'distance_km', label: 'Distance (km)', align: 'right', numeric: true },
    { key: 'estimated_duration_minutes', label: 'Est. Duration', align: 'right', numeric: true },
    { key: 'is_active', label: 'Status' },
    { key: 'actions', label: 'Actions', align: 'right' },
];

const modalOpen = ref(false);
const editingRoute = ref(null);
const deleteError = ref('');

const form = useForm({
    origin_location_id: '',
    destination_location_id: '',
    distance_km: '',
    estimated_duration_minutes: '',
    is_active: true,
});

const formatDuration = (mins) => {
    if (!mins) return '—';
    const h = Math.floor(mins / 60);
    const m = mins % 60;
    return h > 0 ? `${h}h ${m}m` : `${m}m`;
};

const openCreate = () => {
    editingRoute.value = null;
    form.reset();
    form.clearErrors();
    form.origin_location_id = props.locations[0]?.id ?? '';
    form.destination_location_id = props.locations[1]?.id ?? '';
    form.is_active = true;
    modalOpen.value = true;
};

const openEdit = (row) => {
    editingRoute.value = row;
    form.clearErrors();
    form.origin_location_id = row.origin_location_id;
    form.destination_location_id = row.destination_location_id;
    form.distance_km = row.distance_km ?? '';
    form.estimated_duration_minutes = row.estimated_duration_minutes ?? '';
    form.is_active = Boolean(row.is_active);
    modalOpen.value = true;
};

const submit = () => {
    if (editingRoute.value) {
        form.put(`/operator/routes/${editingRoute.value.id}`, {
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    } else {
        form.post('/operator/routes', {
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    }
};

const removeRoute = (row) => {
    deleteError.value = '';
    if (!confirm('Delete this route?')) return;

    router.delete(`/operator/routes/${row.id}`, {
        onError: (errors) => {
            deleteError.value = errors.route || 'Unable to delete route.';
        },
    });
};
</script>

<template>
    <Head title="Routes" />

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-900">Bus Routes</h1>
                <p class="text-sm text-slate-500 mt-0.5">Define origin and destination pairs for your trips.</p>
            </div>
            <Button @click="openCreate">
                <Plus class="h-4 w-4" />
                Add Route
            </Button>
        </div>

        <AlertBanner v-if="deleteError" variant="danger" :message="deleteError" />

        <Card :padded="false">
            <DataTable :columns="columns" :rows="routes.data || []" empty-text="No routes added yet.">
                <template #cell-route="{ row }">
                    <span class="font-medium text-slate-900">
                        {{ row.origin?.name }} → {{ row.destination?.name }}
                    </span>
                </template>

                <template #cell-estimated_duration_minutes="{ value }">
                    <span class="tabular-nums">{{ formatDuration(value) }}</span>
                </template>

                <template #cell-is_active="{ value }">
                    <Badge :variant="value ? 'success' : 'neutral'">
                        {{ value ? 'Active' : 'Inactive' }}
                    </Badge>
                </template>

                <template #cell-actions="{ row }">
                    <div class="inline-flex items-center gap-1">
                        <Button variant="ghost" size="sm" @click="openEdit(row)">
                            <Pencil class="h-3.5 w-3.5" />
                            Edit
                        </Button>
                        <Button variant="ghost" size="sm" @click="removeRoute(row)">
                            <Trash2 class="h-3.5 w-3.5 text-red-600" />
                        </Button>
                    </div>
                </template>
            </DataTable>
            <div v-if="routes.last_page > 1" class="px-4 pb-4">
                <Pagination :paginator="routes" />
            </div>
        </Card>

        <Modal v-model:open="modalOpen" :title="editingRoute ? 'Edit Route' : 'Add Route'">
            <form @submit.prevent="submit" class="space-y-4">
                <Select
                    v-model="form.origin_location_id"
                    label="From (Origin)"
                    :options="locationOptions"
                    required
                    :error="form.errors.origin_location_id"
                />

                <Select
                    v-model="form.destination_location_id"
                    label="To (Destination)"
                    :options="locationOptions"
                    required
                    :error="form.errors.destination_location_id"
                />

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <Input
                        v-model="form.distance_km"
                        type="number"
                        label="Distance (km)"
                        placeholder="e.g. 250"
                        :error="form.errors.distance_km"
                    />
                    <Input
                        v-model="form.estimated_duration_minutes"
                        type="number"
                        label="Duration (minutes)"
                        placeholder="e.g. 360"
                        :error="form.errors.estimated_duration_minutes"
                    />
                </div>

                <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer select-none">
                    <input
                        v-model="form.is_active"
                        type="checkbox"
                        class="h-4 w-4 rounded border-slate-300 text-[#BE123C] focus:ring-[#BE123C]"
                    />
                    Route is active
                </label>

                <div class="flex justify-end gap-2 pt-2">
                    <Button variant="outline" @click="modalOpen = false">Cancel</Button>
                    <Button type="submit" :loading="form.processing">
                        {{ editingRoute ? 'Save Changes' : 'Create Route' }}
                    </Button>
                </div>
            </form>
        </Modal>
    </div>
</template>
