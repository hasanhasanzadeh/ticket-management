<template>
    <section class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold">Tickets</h1>
            <button v-if="user.role === 'USER'" class="rounded bg-brand px-4 py-2 text-white" @click="showCreate = !showCreate">
                New ticket
            </button>
        </div>

        <form v-if="showCreate" class="grid gap-3 rounded-xl bg-white p-4 shadow" @submit.prevent="createTicket">
            <input v-model="form.title" class="rounded border px-3 py-2" placeholder="Title" required>
            <textarea v-model="form.description" class="rounded border px-3 py-2" placeholder="Description" required></textarea>
            <input type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" required @change="onFile">
            <p v-if="formError" class="text-sm text-rose-600">{{ formError }}</p>
            <button class="rounded bg-brand px-4 py-2 text-white" :disabled="saving">{{ saving ? 'Saving...' : 'Submit ticket' }}</button>
        </form>

        <div class="flex flex-wrap gap-3">
            <input v-model="search" class="rounded border px-3 py-2" placeholder="Search" @keyup.enter="load">
            <select v-model="status" class="rounded border px-3 py-2" @change="load">
                <option value="">All statuses</option>
                <option v-for="(label, value) in STATUS_LABELS" :key="value" :value="value">{{ label }}</option>
            </select>
            <button class="rounded border px-3 py-2" @click="load">Filter</button>
        </div>

        <p v-if="loading">Loading tickets...</p>
        <p v-else-if="error" class="text-rose-600">{{ error }}</p>
        <p v-else-if="!tickets.length" class="rounded-xl bg-white p-6 text-slate-500 shadow">No tickets found.</p>
        <div v-else class="flex flex-col gap-3">
            <article v-for="ticket in tickets" :key="ticket.id" class="rounded-xl bg-white p-4 shadow">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="font-semibold">{{ ticket.title }}</h2>
                        <p class="text-sm text-slate-600">{{ ticket.description }}</p>
                    </div>
                    <span class="rounded-full px-3 py-1 text-xs font-medium" :class="STATUS_CLASSES[ticket.status]">
                        {{ STATUS_LABELS[ticket.status] }}
                    </span>
                </div>
                <div class="mt-3 flex flex-wrap gap-2">
                    <button class="rounded border px-3 py-1 text-sm" @click="openHistory(ticket)">History</button>
                    <button class="rounded border px-3 py-1 text-sm" @click="download(ticket)">Download attachment</button>
                </div>
                <ol v-if="history[ticket.id]" class="mt-3 border-s-2 border-slate-200 ps-4 text-sm">
                    <li v-for="item in history[ticket.id]" :key="item.id" class="mb-2">
                        {{ item.action }} → {{ item.to_status }}
                        <span v-if="item.reason"> ({{ item.reason }})</span>
                    </li>
                </ol>
            </article>
        </div>
        <div v-if="meta.last_page > 1" class="flex gap-2">
            <button class="rounded border px-3 py-1" :disabled="page <= 1" @click="page--; load()">Previous</button>
            <button class="rounded border px-3 py-1" :disabled="page >= meta.last_page" @click="page++; load()">Next</button>
        </div>
    </section>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import { api, getToken } from '../../shared/services/api';
import { STATUS_CLASSES, STATUS_LABELS } from '../../shared/utils/status';

defineProps({ user: { type: Object, required: true } });

const tickets = ref([]);
const meta = ref({});
const history = reactive({});
const loading = ref(true);
const saving = ref(false);
const error = ref('');
const formError = ref('');
const showCreate = ref(false);
const search = ref('');
const status = ref('');
const page = ref(1);
const form = reactive({ title: '', description: '', attachment: null });

function onFile(event) {
    form.attachment = event.target.files[0];
}

async function load() {
    loading.value = true;
    error.value = '';
    try {
        const params = new URLSearchParams({ page: String(page.value) });
        if (search.value) params.set('search', search.value);
        if (status.value) params.set('status', status.value);
        const response = await api(`/tickets?${params.toString()}`);
        tickets.value = response.data.items;
        meta.value = response.data.meta;
    } catch (err) {
        error.value = err.message;
    } finally {
        loading.value = false;
    }
}

async function createTicket() {
    saving.value = true;
    formError.value = '';
    try {
        const body = new FormData();
        body.append('title', form.title);
        body.append('description', form.description);
        body.append('attachment', form.attachment);
        await api('/tickets', { method: 'POST', body });
        showCreate.value = false;
        form.title = '';
        form.description = '';
        await load();
    } catch (err) {
        formError.value = err.message;
    } finally {
        saving.value = false;
    }
}

async function openHistory(ticket) {
    const response = await api(`/tickets/${ticket.id}/history`);
    history[ticket.id] = response.data;
}

async function download(ticket) {
    const response = await fetch(`/api/v1/tickets/${ticket.id}/attachment`, {
        headers: { Authorization: `Bearer ${getToken()}`, Accept: 'application/json' },
    });
    const blob = await response.blob();
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = ticket.attachment.original_name;
    link.click();
    URL.revokeObjectURL(url);
}

onMounted(load);
</script>
