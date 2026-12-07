<script setup>
import { ref } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { AlertBanner, Button, Card, Input } from '@/components/common';

const page = usePage();
const user = page.props.auth?.user || {};
const saved = ref(false);

const form = useForm({
    name: user.name || '',
    phone: user.phone || '',
    email: user.email || '',
});

const submit = () => {
    saved.value = false;
    form.patch('/settings/profile', {
        preserveScroll: true,
        onSuccess: () => {
            saved.value = true;
        },
    });
};
</script>

<template>
    <Head title="Profile Settings" />

    <Card title="Profile Information" subtitle="Update your name, mobile number, and email address.">
        <AlertBanner
            v-if="saved"
            variant="success"
            message="Your profile has been updated."
            class="mb-5"
        />

        <form @submit.prevent="submit" class="space-y-4">
            <Input
                v-model="form.name"
                label="Full Name"
                placeholder="Your full name"
                required
                :error="form.errors.name"
            />

            <Input
                v-model="form.phone"
                type="tel"
                inputmode="tel"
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
                label="Email Address (Optional)"
                placeholder="you@example.com"
                :error="form.errors.email"
            />

            <div class="pt-2">
                <Button type="submit" :loading="form.processing">
                    Save Changes
                </Button>
            </div>
        </form>
    </Card>
</template>
