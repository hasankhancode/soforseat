<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { AlertBanner, Button, Card, Input } from '@/components/common';

const saved = ref(false);

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    saved.value = false;
    form.put('/settings/password', {
        preserveScroll: true,
        onSuccess: () => {
            saved.value = true;
            form.reset();
        },
        onError: () => {
            form.reset('current_password', 'password', 'password_confirmation');
        },
    });
};
</script>

<template>
    <Head title="Password & Security" />

    <Card title="Update Password" subtitle="Use a strong password with at least 8 characters.">
        <AlertBanner
            v-if="saved"
            variant="success"
            message="Your password has been updated."
            class="mb-5"
        />

        <form @submit.prevent="submit" class="space-y-4">
            <Input
                v-model="form.current_password"
                type="password"
                label="Current Password"
                placeholder="Enter current password"
                autocomplete="current-password"
                required
                :error="form.errors.current_password"
            />

            <Input
                v-model="form.password"
                type="password"
                label="New Password"
                placeholder="Minimum 8 characters"
                autocomplete="new-password"
                required
                :error="form.errors.password"
            />

            <Input
                v-model="form.password_confirmation"
                type="password"
                label="Confirm New Password"
                placeholder="Re-enter new password"
                autocomplete="new-password"
                required
                :error="form.errors.password_confirmation"
            />

            <div class="pt-2">
                <Button type="submit" :loading="form.processing">
                    Update Password
                </Button>
            </div>
        </form>
    </Card>
</template>
