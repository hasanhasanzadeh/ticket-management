<template>
    <section class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold">Failed deliveries</h1>
            <button class="rounded bg-brand px-4 py-2 text-white" :disabled="!selected.length || busy" @click="bulkRetry">
                Retry selected
            </button>
        </div>
        <p v-if="loading">Loading failed deliveries...</p>
        <p v-else-if="error" class="text-rose-600">{{ error }}</p>
        <p v-else-if="!deliveries.length" class="rounded-xl bg-white p-6 text-slate-500 shadow">No failed deliveries.</p>
        <article v-for="delivery in deliveries" :key="delivery.id" class="rounded-xl bg-white p-4 shadow">
            <label class="flex items-start gap-3">
                <input v-model="selected" type="checkbox" :value="delivery.ticket_id" class="mt-1">
                <div class="flex-1">
                    <h2 class="font-semibold">{{ delivery.title }}</h2>
                    <p class="text-sm text-slate-600">Ticket #{{ delivery.ticket_id }} · Attempts: {{ delivery.attempts }}</p>
                    <p class="mt-1 text-sm text-rose-600">{{ delivery.last_error }}</p>
                    <p class="mt-1 text-xs text-slate-500">Next automatic retry: {{ delivery.next_retry_at || 'n/a' }}</p>
                    <button class="mt-3 rounded bg-brand px-3 py-1 text-sm text-white" :disabled="busy" @click="retry(delivery)">
                        Retry now
                    </button>
                </div>
            </label>
        </article>
        <div v-if="meta.last_page > 1" class="flex gap-2">
            <button class="rounded border px-3 py-1" :disabled="page <= 1 || busy" @click="page--; load()">Previous</button>
            <button class="rounded border px-3 py-1" :disabled="page >= meta.last_page || busy" @click="page++; load()">Next</button>
        </div>
    </section>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { api } from '../../shared/services/api';
import { waitUntil } from '../../shared/utils/wait';

const deliveries = ref([]);
const selected = ref([]);
const meta = ref({});
const page = ref(1);
const loading = ref(true);
const busy = ref(false);
const error = ref('');

async function load() {
    loading.value = true;
    error.value = '';
    try {
        const response = await api(`/external-deliveries/failed?page=${page.value}`);
        deliveries.value = response.data.items;
        meta.value = response.data.meta;
        selected.value = [];
    } catch (err) {
        error.value = err.message;
    } finally {
        loading.value = false;
    }
}

async function waitForTicketsToLeaveFailedList(ticketIds) {
    await waitUntil(async () => {
        const response = await api('/external-deliveries/failed?per_page=50');
        const remaining = new Set(response.data.items.map((item) => item.ticket_id));
        return ticketIds.every((id) => !remaining.has(id));
    });
    await load();
}

async function retry(delivery) {
    if (!confirm('Retry this failed delivery now?')) return;
    busy.value = true;
    error.value = '';
    try {
        await api(`/tickets/${delivery.ticket_id}/retry-delivery`, { method: 'POST' });
        await waitForTicketsToLeaveFailedList([delivery.ticket_id]);
    } catch (err) {
        error.value = err.message;
    } finally {
        busy.value = false;
    }
}

async function bulkRetry() {
    if (!confirm('Retry all selected failed deliveries?')) return;
    busy.value = true;
    error.value = '';
    const ticketIds = [...selected.value];
    try {
        await api('/external-deliveries/retry', { method: 'POST', body: { ticket_ids: ticketIds } });
        await waitForTicketsToLeaveFailedList(ticketIds);
    } catch (err) {
        error.value = err.message;
    } finally {
        busy.value = false;
    }
}

onMounted(load);
</script>
