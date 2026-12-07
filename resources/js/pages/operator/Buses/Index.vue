<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Eye, Pencil, Plus, Trash2 } from '@lucide/vue';
import {
    AlertBanner,
    Badge,
    Button,
    Card,
    DataTable,
    Input,
    Modal,
    Select,
} from '@/components/common';
import BusSeatPreview from '@/components/domain/BusSeatPreview.vue';

defineProps({
    buses: {
        type: Array,
        required: true,
    },
});

const busTypeOptions = [
    { label: 'AC Coach', value: 'ac' },
    { label: 'Non-AC Coach', value: 'non_ac' },
    { label: 'Sleeper Coach', value: 'sleeper' },
    { label: 'Double Decker', value: 'double_decker' },
];

const layoutOptions = [
    { label: '2x2 Standard (4 seats/row)', value: '2x2' },
    { label: '2x1 Business / Sleeper (3 seats/row)', value: '2x1' },
    { label: '1x2 Compact (3 seats/row)', value: '1x2' },
];

const busTypeLabel = {
    ac: 'AC',
    non_ac: 'Non-AC',
    sleeper: 'Sleeper',
    double_decker: 'Double Decker',
};

const columns = [
    { key: 'name', label: 'Bus / Coach' },
    { key: 'bus_type', label: 'Type' },
    { key: 'seat_layout_type', label: 'Layout' },
    { key: 'total_seats', label: 'Seats', align: 'right', numeric: true },
    { key: 'is_active', label: 'Status' },
    { key: 'actions', label: 'Actions', align: 'right' },
];

const modalOpen = ref(false);
const previewModalOpen = ref(false);
const previewBus = ref(null);
const editingBus = ref(null);
const deleteError = ref('');

const form = useForm({
    name: '',
    registration_number: '',
    bus_type: 'ac',
    seat_layout_type: '2x2',
    rows: 10,
    last_row_five: true,
    is_active: true,
});

const livePreview = computed(() => {
    const rowCount = Math.min(15, Math.max(5, Number(form.rows) || 10));
    const layout = form.seat_layout_type;
    const [leftCols, rightCols] = layout === '2x1' ? [2, 1] : layout === '1x2' ? [1, 2] : [2, 2];
    const rows = [];
    let totalSeats = 0;

    for (let r = 0; r < rowCount; r++) {
        const letter = String.fromCharCode(65 + r);
        const isLast = r === rowCount - 1;
        const seats = [];

        if (isLast && form.last_row_five && layout === '2x2') {
            for (let c = 1; c <= 5; c++) {
                seats.push(`${letter}${c}`);
                totalSeats++;
            }
        } else {
            let colNum = 1;
            for (let l = 0; l < leftCols; l++) {
                seats.push(`${letter}${colNum++}`);
                totalSeats++;
            }
            seats.push(null);
            for (let ri = 0; ri < rightCols; ri++) {
                seats.push(`${letter}${colNum++}`);
                totalSeats++;
            }
        }

        rows.push({ row: letter, seats });
    }

    return { totalSeats, seatMap: { rows } };
});

const openCreate = () => {
    editingBus.value = null;
    form.reset();
    form.clearErrors();
    form.bus_type = 'ac';
    form.seat_layout_type = '2x2';
    form.rows = 10;
    form.last_row_five = true;
    form.is_active = true;
    modalOpen.value = true;
};

const openEdit = (row) => {
    editingBus.value = row;
    form.clearErrors();
    form.name = row.name;
    form.registration_number = row.registration_number;
    form.bus_type = row.bus_type;
    form.seat_layout_type = row.seat_layout_type;
    form.rows = row.seat_map?.rows?.length || 10;
    form.last_row_five = Boolean(row.seat_map?.last_row_five);
    form.is_active = Boolean(row.is_active);
    modalOpen.value = true;
};

const openPreview = (row) => {
    previewBus.value = row;
    previewModalOpen.value = true;
};

const submit = () => {
    if (editingBus.value) {
        form.put(`/operator/buses/${editingBus.value.id}`, {
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    } else {
        form.post('/operator/buses', {
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    }
};

const removeBus = (row) => {
    deleteError.value = '';
    if (!confirm(`Delete bus "${row.name}"?`)) return;

    router.delete(`/operator/buses/${row.id}`, {
        onError: (errors) => {
            deleteError.value = errors.bus || 'Unable to delete bus.';
        },
    });
};
</script>

<template>
    <Head title="Fleet & Buses" />

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-slate-900">Fleet & Seat Layouts</h1>
                <p class="text-sm text-slate-500 mt-0.5">Configure your buses and seat maps for trip scheduling.</p>
            </div>
            <Button @click="openCreate">
                <Plus class="h-4 w-4" />
                Add Bus
            </Button>
        </div>

        <AlertBanner v-if="deleteError" variant="danger" :message="deleteError" />

        <Card :padded="false">
            <DataTable :columns="columns" :rows="buses" empty-text="No buses added yet.">
                <template #cell-name="{ row }">
                    <div>
                        <p class="font-medium text-slate-900">{{ row.name }}</p>
                        <p class="text-xs text-slate-500 tabular-nums">{{ row.registration_number }}</p>
                    </div>
                </template>

                <template #cell-bus_type="{ value }">
                    <Badge variant="neutral">{{ busTypeLabel[value] || value }}</Badge>
                </template>

                <template #cell-seat_layout_type="{ value }">
                    <span class="tabular-nums">{{ value }}</span>
                </template>

                <template #cell-is_active="{ value }">
                    <Badge :variant="value ? 'success' : 'neutral'">
                        {{ value ? 'Active' : 'Inactive' }}
                    </Badge>
                </template>

                <template #cell-actions="{ row }">
                    <div class="inline-flex items-center gap-1">
                        <Button variant="ghost" size="sm" @click="openPreview(row)">
                            <Eye class="h-3.5 w-3.5" />
                            Seats
                        </Button>
                        <Button variant="ghost" size="sm" @click="openEdit(row)">
                            <Pencil class="h-3.5 w-3.5" />
                            Edit
                        </Button>
                        <Button variant="ghost" size="sm" @click="removeBus(row)">
                            <Trash2 class="h-3.5 w-3.5 text-red-600" />
                        </Button>
                    </div>
                </template>
            </DataTable>
        </Card>

        <Modal
            v-model:open="modalOpen"
            :title="editingBus ? 'Edit Bus' : 'Add Bus to Fleet'"
            max-width="xl"
        >
            <form @submit.prevent="submit" class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div class="space-y-4">
                    <Input
                        v-model="form.name"
                        label="Coach Name / Model"
                        placeholder="e.g. Scania K410"
                        required
                        :error="form.errors.name"
                    />

                    <Input
                        v-model="form.registration_number"
                        label="Registration Number"
                        placeholder="e.g. DHAKA-METRO-BA-11-2233"
                        required
                        :error="form.errors.registration_number"
                    />

                    <Select
                        v-model="form.bus_type"
                        label="Bus Type"
                        :options="busTypeOptions"
                        required
                        :error="form.errors.bus_type"
                    />

                    <Select
                        v-model="form.seat_layout_type"
                        label="Seat Layout"
                        :options="layoutOptions"
                        required
                        :error="form.errors.seat_layout_type"
                    />

                    <Input
                        v-model="form.rows"
                        type="number"
                        label="Number of Rows (5 - 15)"
                        required
                        :error="form.errors.rows"
                    />

                    <label
                        v-if="form.seat_layout_type === '2x2'"
                        class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer select-none"
                    >
                        <input
                            v-model="form.last_row_five"
                            type="checkbox"
                            class="h-4 w-4 rounded border-slate-300 text-[#BE123C] focus:ring-[#BE123C]"
                        />
                        5 seats in last row (e.g. 41-seat coach)
                    </label>

                    <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer select-none">
                        <input
                            v-model="form.is_active"
                            type="checkbox"
                            class="h-4 w-4 rounded border-slate-300 text-[#BE123C] focus:ring-[#BE123C]"
                        />
                        Bus is active for trips
                    </label>
                </div>

                <div class="space-y-2">
                    <div class="flex items-center justify-between text-xs font-medium text-slate-600">
                        <span>Live Seat Map Preview</span>
                        <span class="tabular-nums text-slate-900">{{ livePreview.totalSeats }} seats</span>
                    </div>
                    <BusSeatPreview :seat-map="livePreview.seatMap" />
                </div>

                <div class="md:col-span-2 flex justify-end gap-2 border-t border-slate-200 pt-4">
                    <Button variant="outline" @click="modalOpen = false">Cancel</Button>
                    <Button type="submit" :loading="form.processing">
                        {{ editingBus ? 'Save Changes' : 'Create Bus' }}
                    </Button>
                </div>
            </form>
        </Modal>

        <Modal
            v-model:open="previewModalOpen"
            :title="previewBus ? `${previewBus.name} (${previewBus.total_seats} seats)` : 'Seat Layout'"
            max-width="sm"
        >
            <BusSeatPreview v-if="previewBus?.seat_map" :seat-map="previewBus.seat_map" />
        </Modal>
    </div>
</template>
