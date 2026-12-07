<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref } from 'vue';
import { Check, ChevronDown, Search } from '@lucide/vue';

const props = defineProps({
    modelValue: {
        type: [String, Number],
        default: '',
    },
    options: {
        type: Array,
        required: true,
    },
    label: {
        type: String,
        default: '',
    },
    placeholder: {
        type: String,
        default: 'Select an option',
    },
    searchPlaceholder: {
        type: String,
        default: 'Type to search...',
    },
    error: {
        type: String,
        default: '',
    },
    bare: {
        type: Boolean,
        default: false,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update:modelValue']);

const rootRef = ref(null);
const searchInputRef = ref(null);
const isOpen = ref(false);
const query = ref('');

const selectedOption = computed(() =>
    props.options.find((opt) => String(opt.value) === String(props.modelValue)),
);

const filteredOptions = computed(() => {
    const q = query.value.trim().toLowerCase();
    if (!q) return props.options;
    return props.options.filter((opt) =>
        opt.label.toLowerCase().includes(q),
    );
});

const toggleOpen = async () => {
    if (props.disabled) return;
    isOpen.value = !isOpen.value;
    if (isOpen.value) {
        query.value = '';
        await nextTick();
        searchInputRef.value?.focus();
    }
};

const selectOption = (opt) => {
    if (opt.disabled) return;
    emit('update:modelValue', opt.value);
    isOpen.value = false;
    query.value = '';
};

const handleClickOutside = (event) => {
    if (rootRef.value && !rootRef.value.contains(event.target)) {
        isOpen.value = false;
    }
};

const handleKeydown = (event) => {
    if (event.key === 'Escape') {
        isOpen.value = false;
    }
};

onMounted(() => {
    document.addEventListener('click', handleClickOutside);
    document.addEventListener('keydown', handleKeydown);
});

onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside);
    document.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <div ref="rootRef" class="relative w-full">
        <label
            v-if="label && !bare"
            class="mb-1.5 block text-sm font-medium text-slate-700"
        >
            {{ label }}
        </label>

        <button
            type="button"
            :disabled="disabled"
            @click="toggleOpen"
            :class="[
                'flex w-full items-center justify-between gap-2 text-left transition-colors cursor-pointer focus:outline-none',
                bare
                    ? 'bg-transparent py-0.5 text-sm font-semibold'
                    : 'min-h-[42px] rounded-lg border bg-white px-3 py-2 text-sm',
                !bare && error ? 'border-red-500' : !bare ? 'border-slate-300 hover:border-slate-400' : '',
                selectedOption ? 'text-slate-900' : 'text-slate-400 font-normal',
            ]"
        >
            <span class="truncate">
                {{ selectedOption ? selectedOption.label : placeholder }}
            </span>
            <ChevronDown
                :class="[
                    'h-4 w-4 shrink-0 text-slate-400 transition-transform duration-150',
                    isOpen ? 'rotate-180 text-[#BE123C]' : '',
                ]"
            />
        </button>

        <p v-if="error && !bare" class="mt-1 text-xs text-red-600">{{ error }}</p>

        <div
            v-if="isOpen"
            class="absolute left-0 right-0 z-50 mt-2 min-w-[220px] rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg"
        >
            <div class="relative mb-1.5 flex items-center border-b border-slate-100 pb-1.5">
                <Search class="absolute left-2.5 h-3.5 w-3.5 text-slate-400 pointer-events-none" />
                <input
                    ref="searchInputRef"
                    v-model="query"
                    type="text"
                    :placeholder="searchPlaceholder"
                    class="w-full rounded-lg bg-slate-50 py-2 pl-8 pr-3 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#BE123C]/20"
                />
            </div>

            <ul class="max-h-56 overflow-y-auto py-0.5 text-sm">
                <li v-if="filteredOptions.length === 0" class="px-3 py-4 text-center text-xs text-slate-500">
                    No matching city found.
                </li>
                <li
                    v-for="opt in filteredOptions"
                    :key="opt.value"
                    @click="selectOption(opt)"
                    :class="[
                        'flex items-center justify-between rounded-lg px-3 py-2 cursor-pointer transition-colors',
                        String(opt.value) === String(modelValue)
                            ? 'bg-[#FFF1F2] font-medium text-[#BE123C]'
                            : 'text-slate-700 hover:bg-slate-50 hover:text-slate-900',
                    ]"
                >
                    <span class="truncate">{{ opt.label }}</span>
                    <Check
                        v-if="String(opt.value) === String(modelValue)"
                        class="h-4 w-4 shrink-0 text-[#BE123C]"
                    />
                </li>
            </ul>
        </div>
    </div>
</template>
