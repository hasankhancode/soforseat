<script setup>
defineProps({
    columns: {
        type: Array,
        required: true,
    },
    rows: {
        type: Array,
        required: true,
    },
    loading: {
        type: Boolean,
        default: false,
    },
    emptyText: {
        type: String,
        default: 'No records found.',
    },
    rowKey: {
        type: String,
        default: 'id',
    },
});

const alignClass = (align) => {
    if (align === 'right') return 'text-right';
    if (align === 'center') return 'text-center';
    return 'text-left';
};
</script>

<template>
    <div class="w-full overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="w-full border-collapse text-sm">
            <thead>
                <tr class="border-b border-slate-200 text-xs font-medium text-slate-500">
                    <th
                        v-for="col in columns"
                        :key="col.key"
                        :class="['px-4 py-3 whitespace-nowrap', alignClass(col.align)]"
                    >
                        {{ col.label }}
                    </th>
                </tr>
            </thead>

            <tbody v-if="loading" class="divide-y divide-slate-100">
                <tr v-for="n in 4" :key="n">
                    <td v-for="col in columns" :key="col.key" class="px-4 py-3.5">
                        <div class="h-4 w-3/4 animate-pulse rounded bg-slate-100" />
                    </td>
                </tr>
            </tbody>

            <tbody v-else-if="rows.length === 0">
                <tr>
                    <td :colspan="columns.length" class="px-4 py-10 text-center text-sm text-slate-500">
                        <slot name="empty">{{ emptyText }}</slot>
                    </td>
                </tr>
            </tbody>

            <tbody v-else class="divide-y divide-slate-100">
                <tr
                    v-for="(row, idx) in rows"
                    :key="row[rowKey] ?? idx"
                    class="transition-colors hover:bg-slate-50/70"
                >
                    <td
                        v-for="col in columns"
                        :key="col.key"
                        :class="[
                            'px-4 py-3.5 text-slate-700 whitespace-nowrap',
                            alignClass(col.align),
                            col.numeric ? 'tabular-nums font-medium text-slate-900' : '',
                        ]"
                    >
                        <slot :name="`cell-${col.key}`" :row="row" :value="row[col.key]">
                            {{ row[col.key] ?? '—' }}
                        </slot>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
