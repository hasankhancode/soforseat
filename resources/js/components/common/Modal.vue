<script setup>
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

const props = defineProps({
    open: {
        type: Boolean,
        required: true,
    },
    title: {
        type: String,
        required: true,
    },
    description: {
        type: String,
        default: '',
    },
    maxWidth: {
        type: String,
        default: 'md',
    },
});

const emit = defineEmits(['update:open']);

const widthClasses = {
    sm: 'sm:max-w-sm',
    md: 'sm:max-w-md',
    lg: 'sm:max-w-lg',
    xl: 'sm:max-w-xl',
};
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent :class="['bg-white border-slate-200', widthClasses[props.maxWidth] || widthClasses.md]">
            <DialogHeader>
                <DialogTitle class="text-slate-900">{{ title }}</DialogTitle>
                <DialogDescription v-if="description" class="text-slate-500">
                    {{ description }}
                </DialogDescription>
            </DialogHeader>

            <div class="py-2">
                <slot />
            </div>

            <DialogFooter v-if="$slots.footer" class="gap-2">
                <slot name="footer" />
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
