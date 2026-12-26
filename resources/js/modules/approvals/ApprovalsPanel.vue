<template>
    <section class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold">Approvals</h1>
            <button class="rounded bg-brand px-4 py-2 text-white" :disabled="!selected.length || busy" @click="bulkApprove">
                Bulk approve selected
            </button>
        </div>
        <p v-if="loading">Loading queue...</p>
        <p v-else-if="error" class="text-rose-600">{{ error }}</p>
        <p v-else-if="!tickets.length" class="rounded-xl bg-white p-6 text-slate-500 shadow">No tickets waiting for your approval.</p>
        <article v-for="ticket in tickets" :key="ticket.id" class="rounded-xl bg-white p-4 shadow">
            <label class="flex items-start gap-3">
                <input v-model="selected" type="checkbox" :value="ticket.id" class="mt-1">
                <div class="flex-1">
                    <h2 class="font-semibold">{{ ticket.title }}</h2>
                    <p class="text-sm text-slate-600">{{ ticket.description }}</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <button class="rounded bg-emerald-600 px-3 py-1 text-sm text-white" :disabled="busy" @click="approve(ticket)">Approve</button>
                        <button class="rounded bg-rose-600 px-3 py-1 text-sm text-white" :disabled="busy" @click="rejecting = ticket">Reject</button>
                    </div>
                </div>
            </label>
        </article>

        <div v-if="rejecting" class="fixed inset-0 flex items-center justify-center bg-black/40 p-4">
            <form class="w-full max-w-md rounded-xl bg-white p-4 shadow" @submit.prevent="confirmReject">
                <h2 class="mb-2 font-semibold">Rejection reason</h2>
                <textarea v-model="reason" class="mb-3 w-full rounded border px-3 py-2" required minlength="3"></textarea>
                <p v-if="error" class="mb-2 text-sm text-rose-600">{{ error }}</p>
                <div class="flex justify-end gap-2">
                    <button type="button" class="rounded border px-3 py-1" @click="rejecting = null">Cancel</button>
                    <button class="rounded bg-rose-600 px-3 py-1 text-white" :disabled="busy">Reject ticket</button>
                </div>
            </form>
        </div>
    </section>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { api } from '../../shared/services/api';

const props = defineProps({ user: { type: Object, required: true } });
const tickets = ref([]);
const selected = ref([]);
const loading = ref(true);
const busy = ref(false);
const error = ref('');
const rejecting = ref(null);
const reason = ref('');

async function load() {
    loading.value = true;
    error.value = '';
    try {
        const status = props.user.role === 'ADMIN_LEVEL_1' ? 'PENDING_LEVEL_1' : 'PENDING_LEVEL_2';
        const response = await api(`/tickets?status=${status}`);
        tickets.value = response.data.items;
        selected.value = [];
    } catch (err) {
        error.value = err.message;
    } finally {
        loading.value = false;
    }
}

async function approve(ticket) {
    if (!confirm('Approve this ticket?')) return;
    busy.value = true;
    error.value = '';
    try {
        await api(`/tickets/${ticket.id}/approve`, { method: 'POST' });
        await load();
    } catch (err) {
        error.value = err.message;
    } finally {
        busy.value = false;
    }
}

async function confirmReject() {
    busy.value = true;
    error.value = '';
    try {
        await api(`/tickets/${rejecting.value.id}/reject`, { method: 'POST', body: { reason: reason.value } });
        rejecting.value = null;
        reason.value = '';
        await load();
    } catch (err) {
        error.value = err.message;
    } finally {
        busy.value = false;
    }
}

async function bulkApprove() {
    if (!confirm('Approve all selected tickets?')) return;
    busy.value = true;
    error.value = '';
    try {
        await api('/tickets/bulk-approve', { method: 'POST', body: { ticket_ids: selected.value } });
        await load();
    } catch (err) {
        error.value = err.message;
    } finally {
        busy.value = false;
    }
}

onMounted(load);
</script>
