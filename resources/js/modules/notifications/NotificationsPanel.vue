<template>
    <section class="flex flex-col gap-4">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-semibold">Notifications</h1>
            <button class="rounded border px-3 py-1 text-sm" :disabled="busy" @click="markAll">Mark all as read</button>
        </div>
        <p v-if="loading">Loading notifications...</p>
        <p v-else-if="error" class="text-rose-600">{{ error }}</p>
        <p v-else-if="!items.length" class="rounded-xl bg-white p-6 text-slate-500 shadow">No notifications yet.</p>
        <article v-for="item in items" :key="item.id" class="rounded-xl bg-white p-4 shadow" :class="{ 'opacity-70': item.read_at }">
            <p class="font-medium">{{ item.data.event }}</p>
            <p class="text-sm text-slate-600">{{ item.data.title }}</p>
            <button v-if="!item.read_at" class="mt-2 text-sm text-brand" :disabled="busy" @click="markRead(item)">Mark as read</button>
        </article>
    </section>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { api } from '../../shared/services/api';

const items = ref([]);
const loading = ref(true);
const busy = ref(false);
const error = ref('');

async function load() {
    loading.value = true;
    error.value = '';
    try {
        const response = await api('/notifications');
        items.value = response.data.items;
    } catch (err) {
        error.value = err.message;
    } finally {
        loading.value = false;
    }
}

async function markRead(item) {
    busy.value = true;
    error.value = '';
    try {
        await api(`/notifications/${item.id}/read`, { method: 'POST' });
        await load();
    } catch (err) {
        error.value = err.message;
    } finally {
        busy.value = false;
    }
}

async function markAll() {
    busy.value = true;
    error.value = '';
    try {
        await api('/notifications/read-all', { method: 'POST' });
        await load();
    } catch (err) {
        error.value = err.message;
    } finally {
        busy.value = false;
    }
}

onMounted(load);
</script>
