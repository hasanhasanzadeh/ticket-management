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
            <p class="font-medium">{{ titleFor(item) }}</p>
            <p class="text-sm text-slate-600">{{ item.data.title }}</p>
            <p v-if="item.data.reason" class="mt-1 text-sm text-slate-500">Reason: {{ item.data.reason }}</p>
            <p v-if="item.data.error" class="mt-1 text-sm text-slate-500">{{ item.data.error }}</p>
            <button v-if="!item.read_at" class="mt-2 text-sm text-brand" :disabled="busy" @click="markRead(item)">Mark as read</button>
        </article>
    </section>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { api } from '../../shared/services/api';

const emit = defineEmits(['updated']);

const items = ref([]);
const loading = ref(true);
const busy = ref(false);
const error = ref('');

const labels = {
    ticket_created: 'Ticket created',
    ticket_approved_level_1: 'Approved by Level 1',
    ticket_approved_level_2: 'Approved by Level 2',
    ticket_rejected: 'Ticket rejected',
    ticket_awaiting_review: 'Ticket awaiting your review',
    external_delivery_succeeded: 'Delivered to external service',
    external_delivery_failed: 'External delivery failed',
};

function titleFor(item) {
    return labels[item.data?.event] || item.data?.event || item.type;
}

async function load() {
    loading.value = true;
    error.value = '';
    try {
        const response = await api('/notifications');
        items.value = response.data.items;
        emit('updated', response.data.unread_count ?? 0);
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
