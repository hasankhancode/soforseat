<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import {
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
    counters: {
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
    { key: 'name', label: 'Counter Name' },
    { key: 'location', label: 'District' },
    { key: 'phone', label: 'Phone' },
    { key: 'is_active', label: 'Status' },
    { key: 'actions', label: 'Actions', align: 'right' },
];

const modalOpen = ref(false);
const editingCounter = ref(null);

const form = useForm({
    location_id: '',
    name: '',
    address: '',
    phone: '',
    is_active: true,
});

const openCreate = () => {
    editingCounter.value = null;
    form.reset();
    form.clearErrors();
    form.location_id = props.locations[0]?.id ?? '';
    form.is_active = true;
    modalOpen.value = true;
};

const openEdit = (row) => {
    editingCounter.value = row;
    form.clearErrors();
    form.location_id = row.location_id;
    form.name = row.name;
    form.address = row.address || '';
    form.phone = row.phone || '';
    form.is_active = Boolean(row.is_active);
    modalOpen.value = true;
};

const submit = () => {
    if (editingCounter.value) {
        form.put(`/operator/counters/${editingCounter.value.id}`, {
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    } else {
        form.post('/operator/counters', {
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    }
};

const removeCounter = (row) => {
    if (!confirm(`Delete counter "${row.name}"?`)) return;
    router.delete(`/operator/counters/${row.id}`);
};
</script>

<template>
    <Head title="Counters" />

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-900">Boarding & Ticket Counters</h1>
                <p class="text-sm text-slate-500 mt-0.5">Manage your company's boarding and dropping counters.</p>
            </div>
            <Button @click="openCreate">
                <Plus class="h-4 w-4" />
                Add Counter
            </Button>
        </div>

        <Card :padded="false">
            <DataTable :columns="columns" :rows="counters.data || []" empty-text="No counters added yet.">
                <template #cell-name="{ row }">
                    <div>
                        <p class="font-medium text-slate-900">{{ row.name }}</p>
                        <p v-if="row.address" class="text-xs text-slate-500">{{ row.address }}</p>
                    </div>
                </template>

                <template #cell-location="{ row }">
                    <span>{{ row.location?.name || '—' }}</span>
                </template>

                <template #cell-phone="{ value }">
                    <span class="tabular-nums">{{ value || '—' }}</span>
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
                        <Button variant="ghost" size="sm" @click="removeCounter(row)">
                            <Trash2 class="h-3.5 w-3.5 text-red-600" />
                        </Button>
                    </div>
                </template>
            </DataTable>
            <div v-if="counters.last_page > 1" class="px-4 pb-4">
                <Pagination :paginator="counters" />
            </div>
        </Card>

        <Modal
            v-model:open="modalOpen"
            :title="editingCounter ? 'Edit Counter' : 'Add Counter'"
        >
            <form @submit.prevent="submit" class="space-y-4">
                <Select
                    v-model="form.location_id"
                    label="District / Hub"
                    :options="locationOptions"
                    required
                    :error="form.errors.location_id"
                />

                <Input
                    v-model="form.name"
                    label="Counter Name"
                    placeholder="e.g. Gabtoli Main Counter"
                    required
                    :error="form.errors.name"
                />

                <Input
                    v-model="form.address"
                    label="Address (Optional)"
                    placeholder="Terminal Road, Gabtoli"
                    :error="form.errors.address"
                />

                <Input
                    v-model="form.phone"
                    type="tel"
                    label="Counter Phone (Optional)"
                    placeholder="01711223344"
                    :error="form.errors.phone"
                />

                <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer select-none">
                    <input
                        v-model="form.is_active"
                        type="checkbox"
                        class="h-4 w-4 rounded border-slate-300 text-[#BE123C] focus:ring-[#BE123C]"
                    />
                    Counter is active
                </label>

                <div class="flex justify-end gap-2 pt-2">
                    <Button variant="outline" @click="modalOpen = false">Cancel</Button>
                    <Button type="submit" :loading="form.processing">
                        {{ editingCounter ? 'Save Changes' : 'Create Counter' }}
                    </Button>
                </div>
            </form>
        </Modal>
    </div>
</template>
