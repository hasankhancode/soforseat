<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { AlertBanner, Button, Input } from '@/components/common';

defineProps({
    status: {
        type: String,
        default: '',
    },
    canResetPassword: {
        type: Boolean,
        default: true,
    },
});

const form = useForm({
    login: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head title="Log in" />

    <div class="mb-6 text-center">
        <h1 class="text-xl font-semibold tracking-tight text-slate-900">Sign in to SoforSeat</h1>
        <p class="mt-1 text-sm text-slate-500">Use your mobile number or email to continue</p>
    </div>

    <AlertBanner v-if="status" variant="success" :message="status" class="mb-5" />

    <form @submit.prevent="submit" class="space-y-4">
        <Input
            v-model="form.login"
            label="Mobile Number or Email"
            placeholder="01711223344 or you@example.com"
            autocomplete="username"
            required
            :error="form.errors.login"
        />

        <div class="space-y-1.5">
            <Input
                v-model="form.password"
                type="password"
                label="Password"
                placeholder="Enter your password"
                autocomplete="current-password"
                required
                :error="form.errors.password"
            />
            <div v-if="canResetPassword" class="flex justify-end">
                <Link
                    href="/forgot-password"
                    class="text-xs font-medium text-[#BE123C] hover:underline"
                >
                    Forgot password?
                </Link>
            </div>
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-600 cursor-pointer select-none">
            <input
                v-model="form.remember"
                type="checkbox"
                class="h-4 w-4 rounded border-slate-300 text-[#BE123C] focus:ring-[#BE123C]"
            />
            Keep me signed in
        </label>

        <Button type="submit" :loading="form.processing" full-width>
            Sign in
        </Button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-600">
        Don't have an account?
        <Link href="/register" class="font-medium text-[#BE123C] hover:underline">
            Create account
        </Link>
    </p>
</template>
