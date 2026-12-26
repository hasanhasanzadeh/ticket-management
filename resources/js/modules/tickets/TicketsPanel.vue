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
            <input type="file" accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp" required @change="onFile">
            <p class="text-xs text-slate-500">PDF or image, max 5 MB. Persian file names are allowed.</p>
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
                    <button class="rounded border px-3 py-1 text-sm" @click="openDetails(ticket)">Details</button>
                    <button class="rounded border px-3 py-1 text-sm" @click="download(ticket)">Download attachment</button>
                </div>
            </article>
        </div>
        <div v-if="meta.last_page > 1" class="flex gap-2">
            <button class="rounded border px-3 py-1" :disabled="page <= 1" @click="page--; load()">Previous</button>
            <button class="rounded border px-3 py-1" :disabled="page >= meta.last_page" @click="page++; load()">Next</button>
        </div>

        <div v-if="details" class="fixed inset-0 flex items-center justify-center bg-black/40 p-4">
            <article class="max-h-[90vh] w-full max-w-2xl overflow-auto rounded-xl bg-white p-5 shadow">
                <div class="mb-3 flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-semibold">{{ details.title }}</h2>
                        <p class="text-sm text-slate-500">Ticket #{{ details.id }}</p>
                    </div>
                    <button class="rounded border px-3 py-1 text-sm" @click="details = null">Close</button>
                </div>
                <p class="mb-3 text-slate-700">{{ details.description }}</p>
                <p class="text-sm">Status: {{ STATUS_LABELS[details.status] }}</p>
                <p v-if="details.rejection_reason" class="text-sm text-rose-600">Reason: {{ details.rejection_reason }}</p>
                <p class="text-sm">Attachment: {{ details.attachment.original_name }}</p>
                <p v-if="details.external_reference" class="text-sm">External reference: {{ details.external_reference }}</p>
                <p v-if="details.user" class="text-sm">Owner: {{ details.user.name }} ({{ details.user.email }})</p>
                <button class="mt-3 rounded border px-3 py-1 text-sm" @click="download(details)">Download attachment</button>
                <h3 class="mt-4 font-semibold">History</h3>
                <ol class="mt-2 border-s-2 border-slate-200 ps-4 text-sm">
                    <li v-for="item in history" :key="item.id" class="mb-2">
                        {{ item.action }} → {{ item.to_status }}
                        <span v-if="item.reason"> ({{ item.reason }})</span>
                    </li>
                </ol>
            </article>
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
const details = ref(null);
const history = ref([]);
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
    form.attachment = event.target.files[0] || null;
    formError.value = '';
}

function firstValidationError(err) {
    if (!err?.errors || typeof err.errors !== 'object') {
        return err?.message || 'Request failed.';
    }

    const messages = Object.values(err.errors).flat().filter(Boolean);

    return messages[0] || err.message || 'Validation failed.';
}

function validateAttachment(file) {
    if (!file) {
        return 'A PDF or image attachment is required.';
    }

    if (file.size > 5 * 1024 * 1024) {
        return 'The attachment must not be larger than 5 MB.';
    }

    const allowedTypes = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];
    const allowedExtensions = ['.pdf', '.jpg', '.jpeg', '.png', '.webp'];
    const name = (file.name || '').toLowerCase();
    const typeOk = !file.type || allowedTypes.includes(file.type);
    const extensionOk = allowedExtensions.some((extension) => name.endsWith(extension));

    if (!typeOk && !extensionOk) {
        return 'The attachment must be a PDF or image (jpg, jpeg, png, webp).';
    }

    return '';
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
        const attachmentError = validateAttachment(form.attachment);
        if (attachmentError) {
            formError.value = attachmentError;
            return;
        }

        const body = new FormData();
        body.append('title', form.title);
        body.append('description', form.description);
        body.append('attachment', form.attachment, form.attachment.name);
        await api('/tickets', { method: 'POST', body });
        showCreate.value = false;
        form.title = '';
        form.description = '';
        form.attachment = null;
        await load();
    } catch (err) {
        formError.value = firstValidationError(err);
    } finally {
        saving.value = false;
    }
}

async function openDetails(ticket) {
    error.value = '';
    try {
        const [ticketResponse, historyResponse] = await Promise.all([
            api(`/tickets/${ticket.id}`),
            api(`/tickets/${ticket.id}/history`),
        ]);
        details.value = ticketResponse.data;
        history.value = historyResponse.data;
    } catch (err) {
        error.value = err.message;
    }
}

async function download(ticket) {
    error.value = '';
    try {
        const response = await fetch(`/api/v1/tickets/${ticket.id}/attachment`, {
            headers: { Authorization: `Bearer ${getToken()}`, Accept: 'application/json' },
        });
        if (!response.ok) {
            throw new Error('Attachment could not be downloaded.');
        }
        const blob = await response.blob();
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = ticket.attachment.original_name;
        link.click();
        URL.revokeObjectURL(url);
    } catch (err) {
        error.value = err.message;
    }
}

onMounted(load);
</script>
