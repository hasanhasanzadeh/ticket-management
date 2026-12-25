<template>
    <section class="mx-auto max-w-md rounded-xl bg-white p-6 shadow">
        <h1 class="mb-4 text-xl font-semibold">{{ mode === 'login' ? 'Sign in' : 'Create account' }}</h1>
        <form class="flex flex-col gap-3" @submit.prevent="submit">
            <label v-if="mode === 'register'" class="flex flex-col gap-1 text-sm">
                Name
                <input v-model="form.name" class="rounded border border-slate-300 px-3 py-2" required>
            </label>
            <label class="flex flex-col gap-1 text-sm">
                Email
                <input v-model="form.email" type="email" class="rounded border border-slate-300 px-3 py-2" required>
            </label>
            <label class="flex flex-col gap-1 text-sm">
                Password
                <input v-model="form.password" type="password" class="rounded border border-slate-300 px-3 py-2" required>
            </label>
            <label v-if="mode === 'register'" class="flex flex-col gap-1 text-sm">
                Confirm password
                <input v-model="form.password_confirmation" type="password" class="rounded border border-slate-300 px-3 py-2" required>
            </label>
            <p v-if="error" class="text-sm text-rose-600">{{ error }}</p>
            <button class="rounded bg-brand px-4 py-2 text-white" :disabled="loading">
                {{ loading ? 'Please wait...' : (mode === 'login' ? 'Login' : 'Register') }}
            </button>
        </form>
        <button class="mt-4 text-sm text-brand" @click="mode = mode === 'login' ? 'register' : 'login'">
            {{ mode === 'login' ? 'Need an account? Register' : 'Already registered? Login' }}
        </button>
        <p class="mt-4 text-xs text-slate-500">Development admins: admin1@example.com / admin2@example.com — password Admin@123456</p>
    </section>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { api } from '../../shared/services/api';

const emit = defineEmits(['authenticated']);
const mode = ref('login');
const loading = ref(false);
const error = ref('');
const form = reactive({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

async function submit() {
    loading.value = true;
    error.value = '';
    try {
        const path = mode.value === 'login' ? '/login' : '/register';
        const response = await api(path, { method: 'POST', body: form });
        emit('authenticated', response.data);
    } catch (err) {
        error.value = err.message;
    } finally {
        loading.value = false;
    }
}
</script>
