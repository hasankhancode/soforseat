<script setup>
import { computed, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { Pencil, Plus } from '@lucide/vue';
import { Badge, Button, Card, DataTable, Input, Modal, Select } from '@/components/common';

const props = defineProps({
    staff: {
        type: Array,
        required: true,
    },
    counters: {
        type: Array,
        required: true,
    },
});

const counterOptions = computed(() =>
    props.counters.map((c) => ({
        label: c.name,
        value: c.id,
    })),
);

const columns = [
    { key: 'name', label: 'Staff Name' },
    { key: 'phone', label: 'Mobile' },
    { key: 'counter', label: 'Assigned Counter' },
    { key: 'is_active', label: 'Status' },
    { key: 'actions', label: 'Actions', align: 'right' },
];

const modalOpen = ref(false);
const editingStaff = ref(null);

const form = useForm({
    name: '',
    phone: '',
    email: '',
    counter_id: '',
    password: '',
    is_active: true,
});

const openCreate = () => {
    editingStaff.value = null;
    form.reset();
    form.clearErrors();
    form.counter_id = props.counters[0]?.id ?? '';
    form.is_active = true;
    modalOpen.value = true;
};

const openEdit = (row) => {
    editingStaff.value = row;
    form.clearErrors();
    form.name = row.name;
    form.counter_id = row.counter_id ?? '';
    form.is_active = Boolean(row.is_active);
    modalOpen.value = true;
};

const submit = () => {
    if (editingStaff.value) {
        form.put(`/operator/staff/${editingStaff.value.id}`, {
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    } else {
        form.post('/operator/staff', {
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    }
};
</script>

<template>
    <Head title="Counter Staff" />

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-900">Counter Staff</h1>
                <p class="text-sm text-slate-500 mt-0.5">Create Counter Master accounts and assign them to your counters.</p>
            </div>
            <Button @click="openCreate">
                <Plus class="h-4 w-4" />
                Add Staff
            </Button>
        </div>

        <Card :padded="false">
            <DataTable :columns="columns" :rows="staff" empty-text="No counter staff added yet.">
                <template #cell-name="{ row }">
                    <div>
                        <p class="font-medium text-slate-900">{{ row.name }}</p>
                        <p v-if="row.email" class="text-xs text-slate-500">{{ row.email }}</p>
                    </div>
                </template>
                <template #cell-phone="{ value }">
                    <span class="tabular-nums">{{ value }}</span>
                </template>
                <template #cell-counter="{ row }">
                    <span>{{ row.counter?.name || 'Unassigned' }}</span>
                </template>
                <template #cell-is_active="{ value }">
                    <Badge :variant="value ? 'success' : 'danger'">
                        {{ value ? 'Active' : 'Suspended' }}
                    </Badge>
                </template>
                <template #cell-actions="{ row }">
                    <Button variant="ghost" size="sm" @click="openEdit(row)">
                        <Pencil class="h-3.5 w-3.5" />
                        Edit
                    </Button>
                </template>
            </DataTable>
        </Card>

        <Modal
            v-model:open="modalOpen"
            :title="editingStaff ? 'Edit Counter Staff' : 'Add Counter Staff'"
        >
            <form @submit.prevent="submit" class="space-y-4">
                <Input
                    v-model="form.name"
                    label="Full Name"
                    placeholder="e.g. Kamal Hossain"
                    required
                    :error="form.errors.name"
                />

                <template v-if="!editingStaff">
                    <Input
                        v-model="form.phone"
                        type="tel"
                        label="Mobile Number"
                        placeholder="01711223344"
                        required
                        :error="form.errors.phone"
                    >
                        <template #prefix>+88</template>
                    </Input>

                    <Input
                        v-model="form.email"
                        type="email"
                        label="Email (Optional)"
                        placeholder="staff@company.com"
                        :error="form.errors.email"
                    />

                    <Input
                        v-model="form.password"
                        type="password"
                        label="Initial Password"
                        placeholder="Minimum 8 characters"
                        required
                        :error="form.errors.password"
                    />
                </template>

                <Select
                    v-model="form.counter_id"
                    label="Assign Counter"
                    :options="counterOptions"
                    required
                    :error="form.errors.counter_id"
                />

                <label
                    v-if="editingStaff"
                    class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer select-none"
                >
                    <input
                        v-model="form.is_active"
                        type="checkbox"
                        class="h-4 w-4 rounded border-slate-300 text-[#BE123C] focus:ring-[#BE123C]"
                    />
                    Account is active
                </label>

                <div class="flex justify-end gap-2 pt-2">
                    <Button variant="outline" @click="modalOpen = false">Cancel</Button>
                    <Button type="submit" :loading="form.processing">
                        {{ editingStaff ? 'Save Changes' : 'Create Staff' }}
                    </Button>
                </div>
            </form>
        </Modal>
    </div>
</template>
