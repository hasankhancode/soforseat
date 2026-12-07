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
    locations: {
        type: Object,
        required: true,
    },
    divisions: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({ search: '', division: '' }),
    },
});

const search = ref(props.filters.search || '');
const divisionFilter = ref(props.filters.division || '');

const divisionOptions = [
    { label: 'Dhaka', value: 'Dhaka' },
    { label: 'Chattogram', value: 'Chattogram' },
    { label: 'Sylhet', value: 'Sylhet' },
    { label: 'Rajshahi', value: 'Rajshahi' },
    { label: 'Khulna', value: 'Khulna' },
    { label: 'Barishal', value: 'Barishal' },
    { label: 'Rangpur', value: 'Rangpur' },
    { label: 'Mymensingh', value: 'Mymensingh' },
];

const filterOptions = computed(() => [
    { label: 'All Divisions', value: '' },
    ...divisionOptions,
]);

const columns = [
    { key: 'name', label: 'District / Hub' },
    { key: 'division', label: 'Division' },
    { key: 'slug', label: 'Slug' },
    { key: 'is_active', label: 'Status' },
    { key: 'actions', label: 'Actions', align: 'right' },
];

const modalOpen = ref(false);
const editingLocation = ref(null);
const deleteError = ref('');

const form = useForm({
    name: '',
    division: 'Dhaka',
    is_active: true,
});

const applyFilters = () => {
    router.get(
        '/admin/locations',
        {
            search: search.value || undefined,
            division: divisionFilter.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

const openCreate = () => {
    editingLocation.value = null;
    form.reset();
    form.clearErrors();
    form.division = 'Dhaka';
    form.is_active = true;
    modalOpen.value = true;
};

const openEdit = (row) => {
    editingLocation.value = row;
    form.clearErrors();
    form.name = row.name;
    form.division = row.division || 'Dhaka';
    form.is_active = Boolean(row.is_active);
    modalOpen.value = true;
};

const submit = () => {
    if (editingLocation.value) {
        form.put(`/admin/locations/${editingLocation.value.id}`, {
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    } else {
        form.post('/admin/locations', {
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    }
};

const removeLocation = (row) => {
    deleteError.value = '';
    if (!confirm(`Delete "${row.name}"?`)) return;

    router.delete(`/admin/locations/${row.id}`, {
        onError: (errors) => {
            deleteError.value = errors.location || 'Unable to delete location.';
        },
    });
};
</script>

<template>
    <Head title="Locations" />

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-900">Locations & Districts</h1>
                <p class="text-sm text-slate-500 mt-0.5">Manage cities and bus hubs available for routes and counters.</p>
            </div>
            <Button @click="openCreate">
                <Plus class="h-4 w-4" />
                Add Location
            </Button>
        </div>

        <AlertBanner v-if="deleteError" variant="danger" :message="deleteError" />

        <Card :padded="false">
            <div class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center">
                <div class="flex-1">
                    <Input
                        v-model="search"
                        placeholder="Search district or hub..."
                        @keyup.enter="applyFilters"
                    />
                </div>
                <div class="w-full sm:w-48">
                    <Select
                        v-model="divisionFilter"
                        :options="filterOptions"
                        placeholder="All Divisions"
                        @update:model-value="applyFilters"
                    />
                </div>
                <Button variant="outline" @click="applyFilters">Filter</Button>
            </div>

            <DataTable :columns="columns" :rows="locations.data || []" empty-text="No locations matched your filter.">
                <template #cell-name="{ value }">
                    <span class="font-medium text-slate-900">{{ value }}</span>
                </template>

                <template #cell-slug="{ value }">
                    <span class="text-xs font-mono text-slate-500">{{ value }}</span>
                </template>

                <template #cell-is_active="{ value }">
                    <Badge :variant="value ? 'success' : 'neutral'">
                        {{ value ? 'Active' : 'Inactive' }}
                    </Badge>
                </template>

                <template #cell-actions="{ row }">
                    <div class="inline-flex items-center gap-1.5">
                        <Button variant="ghost" size="sm" @click="openEdit(row)">
                            <Pencil class="h-3.5 w-3.5" />
                            Edit
                        </Button>
                        <Button variant="ghost" size="sm" @click="removeLocation(row)">
                            <Trash2 class="h-3.5 w-3.5 text-red-600" />
                        </Button>
                    </div>
                </template>
            </DataTable>
            <div v-if="locations.last_page > 1" class="px-4 pb-4">
                <Pagination :paginator="locations" />
            </div>
        </Card>

        <Modal
            v-model:open="modalOpen"
            :title="editingLocation ? 'Edit Location' : 'Add Location'"
            description="Districts appear in passenger search and counter setup."
        >
            <form @submit.prevent="submit" class="space-y-4">
                <Input
                    v-model="form.name"
                    label="District / Hub Name"
                    placeholder="e.g. Dhaka"
                    required
                    :error="form.errors.name || form.errors.slug"
                />

                <Select
                    v-model="form.division"
                    label="Division"
                    :options="divisionOptions"
                    required
                    :error="form.errors.division"
                />

                <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer select-none">
                    <input
                        v-model="form.is_active"
                        type="checkbox"
                        class="h-4 w-4 rounded border-slate-300 text-[#BE123C] focus:ring-[#BE123C]"
                    />
                    Active for route & counter selection
                </label>

                <div class="flex justify-end gap-2 pt-2">
                    <Button variant="outline" @click="modalOpen = false">Cancel</Button>
                    <Button type="submit" :loading="form.processing">
                        {{ editingLocation ? 'Save Changes' : 'Create Location' }}
                    </Button>
                </div>
            </form>
        </Modal>
    </div>
</template>
