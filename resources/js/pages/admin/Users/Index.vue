<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { AlertBanner, Badge, Button, Card, DataTable, Input, Pagination, Select } from '@/components/common';

const props = defineProps({
    users: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({ search: '', role: '' }),
    },
});

const search = ref(props.filters.search || '');
const roleFilter = ref(props.filters.role || '');
const toggleError = ref('');

const roleOptions = [
    { label: 'All Roles', value: '' },
    { label: 'Passenger', value: 'passenger' },
    { label: 'Counter Master', value: 'counter_master' },
    { label: 'Operator Admin', value: 'operator_admin' },
    { label: 'Super Admin', value: 'super_admin' },
];

const columns = [
    { key: 'name', label: 'Name' },
    { key: 'phone', label: 'Mobile' },
    { key: 'email', label: 'Email' },
    { key: 'role_label', label: 'Role' },
    { key: 'is_active', label: 'Status' },
    { key: 'actions', label: 'Action', align: 'right' },
];

const applyFilters = () => {
    router.get(
        '/admin/users',
        {
            search: search.value || undefined,
            role: roleFilter.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

const toggleUser = (row) => {
    toggleError.value = '';
    router.patch(`/admin/users/${row.id}/toggle-active`, {}, {
        onError: (errors) => {
            toggleError.value = errors.user || 'Unable to update user.';
        },
    });
};
</script>

<template>
    <Head title="Users" />

    <div class="space-y-6">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Platform Users</h1>
            <p class="text-sm text-slate-500 mt-0.5">View passengers, counter staff, and operator admins.</p>
        </div>

        <AlertBanner v-if="toggleError" variant="danger" :message="toggleError" />

        <Card :padded="false">
            <div class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center">
                <div class="flex-1">
                    <Input
                        v-model="search"
                        placeholder="Search by name, mobile, or email..."
                        @keyup.enter="applyFilters"
                    />
                </div>
                <div class="w-full sm:w-48">
                    <Select
                        v-model="roleFilter"
                        :options="roleOptions"
                        @update:model-value="applyFilters"
                    />
                </div>
                <Button variant="outline" @click="applyFilters">Filter</Button>
            </div>

            <DataTable :columns="columns" :rows="users.data || []" empty-text="No users found.">
                <template #cell-name="{ value }">
                    <span class="font-medium text-slate-900">{{ value }}</span>
                </template>
                <template #cell-phone="{ value }">
                    <span class="tabular-nums">{{ value || '—' }}</span>
                </template>
                <template #cell-role_label="{ value }">
                    <Badge variant="neutral">{{ value }}</Badge>
                </template>
                <template #cell-is_active="{ value }">
                    <Badge :variant="value ? 'success' : 'danger'">
                        {{ value ? 'Active' : 'Suspended' }}
                    </Badge>
                </template>
                <template #cell-actions="{ row }">
                    <Button variant="ghost" size="sm" @click="toggleUser(row)">
                        {{ row.is_active ? 'Suspend' : 'Activate' }}
                    </Button>
                </template>
            </DataTable>
            <div v-if="users.last_page > 1" class="px-4 pb-4">
                <Pagination :paginator="users" />
            </div>
        </Card>
    </div>
</template>
