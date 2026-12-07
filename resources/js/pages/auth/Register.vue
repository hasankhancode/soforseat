<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Button, Input } from '@/components/common';

const form = useForm({
    name: '',
    phone: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post('/register', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head title="Create Account" />

    <div class="mb-6 text-center">
        <h1 class="text-xl font-semibold tracking-tight text-slate-900">Create your account</h1>
        <p class="mt-1 text-sm text-slate-500">Book bus tickets across Bangladesh in seconds</p>
    </div>

    <form @submit.prevent="submit" class="space-y-4">
        <Input
            v-model="form.name"
            label="Full Name"
            placeholder="e.g. Hasan Mahmud"
            autocomplete="name"
            required
            :error="form.errors.name"
        />

        <Input
            v-model="form.phone"
            type="tel"
            inputmode="tel"
            label="Mobile Number"
            placeholder="01711223344"
            autocomplete="tel"
            required
            hint="11-digit Bangladesh mobile number"
            :error="form.errors.phone"
        >
            <template #prefix>+88</template>
        </Input>

        <Input
            v-model="form.email"
            type="email"
            label="Email Address (Optional)"
            placeholder="you@example.com"
            autocomplete="email"
            :error="form.errors.email"
        />

        <Input
            v-model="form.password"
            type="password"
            label="Password"
            placeholder="Minimum 8 characters"
            autocomplete="new-password"
            required
            :error="form.errors.password"
        />

        <Input
            v-model="form.password_confirmation"
            type="password"
            label="Confirm Password"
            placeholder="Re-enter password"
            autocomplete="new-password"
            required
            :error="form.errors.password_confirmation"
        />

        <Button type="submit" :loading="form.processing" full-width>
            Create account
        </Button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-600">
        Already have an account?
        <Link href="/login" class="font-medium text-[#BE123C] hover:underline">
            Sign in
        </Link>
    </p>
</template>
