<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { CheckCircle2, PauseCircle, Pencil, Plus } from '@lucide/vue';
import {
    Badge,
    Button,
    Card,
    DataTable,
    Input,
    Modal,
    Select,
} from '@/components/common';

const props = defineProps({
    operators: {
        type: Array,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({ search: '', status: '' }),
    },
});

const search = ref(props.filters.search || '');
const statusFilter = ref(props.filters.status || '');

const statusFilterOptions = [
    { label: 'All Statuses', value: '' },
    { label: 'Approved', value: 'approved' },
    { label: 'Pending', value: 'pending' },
    { label: 'Suspended', value: 'suspended' },
];

const statusOptions = [
    { label: 'Approved', value: 'approved' },
    { label: 'Pending', value: 'pending' },
    { label: 'Suspended', value: 'suspended' },
];

const statusVariant = {
    approved: 'success',
    pending: 'warning',
    suspended: 'danger',
};

const columns = [
    { key: 'name', label: 'Operator' },
    { key: 'phone', label: 'Phone' },
    { key: 'counters_count', label: 'Counters', align: 'right', numeric: true },
    { key: 'buses_count', label: 'Buses', align: 'right', numeric: true },
    { key: 'commission_rate', label: 'Commission', align: 'right', numeric: true },
    { key: 'status', label: 'Status' },
    { key: 'actions', label: 'Actions', align: 'right' },
];

const modalOpen = ref(false);
const editingOperator = ref(null);

const form = useForm({
    name: '',
    trade_license: '',
    phone: '',
    email: '',
    commission_rate: '5.00',
    status: 'approved',
    admin_name: '',
    admin_phone: '',
    admin_email: '',
    admin_password: '',
});

const applyFilters = () => {
    router.get(
        '/admin/operators',
        {
            search: search.value || undefined,
            status: statusFilter.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

const openCreate = () => {
    editingOperator.value = null;
    form.reset();
    form.clearErrors();
    form.commission_rate = '5.00';
    form.status = 'approved';
    modalOpen.value = true;
};

const openEdit = (row) => {
    editingOperator.value = row;
    form.clearErrors();
    form.name = row.name;
    form.trade_license = row.trade_license || '';
    form.phone = row.phone;
    form.email = row.email || '';
    form.commission_rate = String(row.commission_rate ?? '5.00');
    form.status = row.status;
    modalOpen.value = true;
};

const submit = () => {
    if (editingOperator.value) {
        form.put(`/admin/operators/${editingOperator.value.id}`, {
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    } else {
        form.post('/admin/operators', {
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    }
};

const approveOperator = (row) => {
    router.patch(`/admin/operators/${row.id}/approve`);
};

const suspendOperator = (row) => {
    if (!confirm(`Suspend "${row.name}"?`)) return;
    router.patch(`/admin/operators/${row.id}/suspend`);
};
</script>

<template>
    <Head title="Bus Operators" />

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-900">Bus Operators</h1>
                <p class="text-sm text-slate-500 mt-0.5">Onboard bus companies, manage commissions, and control approvals.</p>
            </div>
            <Button @click="openCreate">
                <Plus class="h-4 w-4" />
                Add Operator
            </Button>
        </div>

        <Card :padded="false">
            <div class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center">
                <div class="flex-1">
                    <Input
                        v-model="search"
                        placeholder="Search company name or phone..."
                        @keyup.enter="applyFilters"
                    />
                </div>
                <div class="w-full sm:w-44">
                    <Select
                        v-model="statusFilter"
                        :options="statusFilterOptions"
                        @update:model-value="applyFilters"
                    />
                </div>
                <Button variant="outline" @click="applyFilters">Filter</Button>
            </div>

            <DataTable :columns="columns" :rows="operators" empty-text="No bus operators found.">
                <template #cell-name="{ row }">
                    <div>
                        <p class="font-medium text-slate-900">{{ row.name }}</p>
                        <p v-if="row.trade_license" class="text-xs text-slate-500">TL: {{ row.trade_license }}</p>
                    </div>
                </template>

                <template #cell-phone="{ value }">
                    <span class="tabular-nums">{{ value }}</span>
                </template>

                <template #cell-commission_rate="{ value }">
                    <span class="tabular-nums">{{ value }}%</span>
                </template>

                <template #cell-status="{ value }">
                    <Badge :variant="statusVariant[value] || 'neutral'">
                        {{ value }}
                    </Badge>
                </template>

                <template #cell-actions="{ row }">
                    <div class="inline-flex items-center gap-1">
                        <Button
                            v-if="row.status !== 'approved'"
                            variant="ghost"
                            size="sm"
                            @click="approveOperator(row)"
                        >
                            <CheckCircle2 class="h-3.5 w-3.5 text-emerald-700" />
                            Approve
                        </Button>
                        <Button
                            v-if="row.status === 'approved'"
                            variant="ghost"
                            size="sm"
                            @click="suspendOperator(row)"
                        >
                            <PauseCircle class="h-3.5 w-3.5 text-amber-700" />
                            Suspend
                        </Button>
                        <Button variant="ghost" size="sm" @click="openEdit(row)">
                            <Pencil class="h-3.5 w-3.5" />
                            Edit
                        </Button>
                    </div>
                </template>
            </DataTable>
        </Card>

        <Modal
            v-model:open="modalOpen"
            :title="editingOperator ? 'Edit Operator' : 'Onboard Bus Operator'"
            max-width="lg"
        >
            <form @submit.prevent="submit" class="space-y-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <Input
                        v-model="form.name"
                        label="Company Name"
                        placeholder="e.g. Hanif Enterprise"
                        required
                        :error="form.errors.name || form.errors.slug"
                    />
                    <Input
                        v-model="form.trade_license"
                        label="Trade License (Optional)"
                        placeholder="TL-12345"
                        :error="form.errors.trade_license"
                    />
                    <Input
                        v-model="form.phone"
                        type="tel"
                        label="Company Phone"
                        placeholder="01711223344"
                        required
                        :error="form.errors.phone"
                    />
                    <Input
                        v-model="form.email"
                        type="email"
                        label="Company Email (Optional)"
                        placeholder="info@company.com"
                        :error="form.errors.email"
                    />
                    <Input
                        v-model="form.commission_rate"
                        type="number"
                        label="Commission (%)"
                        required
                        :error="form.errors.commission_rate"
                    />
                    <Select
                        v-model="form.status"
                        label="Status"
                        :options="statusOptions"
                        required
                        :error="form.errors.status"
                    />
                </div>

                <div v-if="!editingOperator" class="border-t border-slate-200 pt-4 space-y-3">
                    <p class="text-sm font-semibold text-slate-900">Primary Operator Admin Account</p>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <Input
                            v-model="form.admin_name"
                            label="Admin Name"
                            placeholder="e.g. Tariqul Islam"
                            required
                            :error="form.errors.admin_name"
                        />
                        <Input
                            v-model="form.admin_phone"
                            type="tel"
                            label="Admin Mobile"
                            placeholder="01811223344"
                            required
                            :error="form.errors.admin_phone"
                        />
                        <Input
                            v-model="form.admin_email"
                            type="email"
                            label="Admin Email (Optional)"
                            placeholder="admin@company.com"
                            :error="form.errors.admin_email"
                        />
                        <Input
                            v-model="form.admin_password"
                            type="password"
                            label="Initial Password"
                            placeholder="Minimum 8 characters"
                            required
                            :error="form.errors.admin_password"
                        />
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <Button variant="outline" @click="modalOpen = false">Cancel</Button>
                    <Button type="submit" :loading="form.processing">
                        {{ editingOperator ? 'Save Changes' : 'Create Operator' }}
                    </Button>
                </div>
            </form>
        </Modal>
    </div>
</template>
