<template>
    <section class="flex flex-col gap-4">
        <h1 class="text-2xl font-semibold">Dashboard</h1>
        <p v-if="loading">Loading statistics...</p>
        <p v-else-if="error" class="text-rose-600">{{ error }}</p>
        <div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <article v-for="card in cards" :key="card.label" class="rounded-xl bg-white p-4 shadow">
                <p class="text-sm text-slate-500">{{ card.label }}</p>
                <p class="mt-2 text-2xl font-semibold">{{ card.value }}</p>
            </article>
        </div>
        <div v-if="stats?.reporting" class="rounded-xl bg-white p-4 shadow">
            <h2 class="mb-2 font-semibold">Reporting</h2>
            <p>Total tickets: {{ stats.reporting.total_tickets }}</p>
            <p>External success rate: {{ stats.reporting.external_success_rate ?? 'n/a' }}</p>
            <p>External failure rate: {{ stats.reporting.external_failure_rate ?? 'n/a' }}</p>
        </div>
    </section>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { api } from '../../shared/services/api';

const props = defineProps({ user: { type: Object, required: true } });
const stats = ref(null);
const loading = ref(true);
const error = ref('');

const cards = computed(() => {
    if (!stats.value) {
        return [];
    }
    if (props.user.role === 'USER') {
        return [
            { label: 'Total', value: stats.value.total_tickets },
            { label: 'Pending', value: stats.value.pending_tickets },
            { label: 'Rejected', value: stats.value.rejected_tickets },
            { label: 'Completed', value: stats.value.completed_tickets },
        ];
    }
    if (props.user.role === 'ADMIN_LEVEL_1') {
        return [
            { label: 'Pending Level 1', value: stats.value.pending_level_1 },
            { label: 'Approved by you', value: stats.value.approval_statistics?.approved ?? 0 },
            { label: 'Rejected by you', value: stats.value.approval_statistics?.rejected ?? 0 },
        ];
    }
    return [
        { label: 'Pending Level 2', value: stats.value.pending_level_2 },
        { label: 'Failed deliveries', value: stats.value.external_service_status?.failed ?? 0 },
        { label: 'Awaiting retry', value: stats.value.retry_statistics?.awaiting_retry ?? 0 },
    ];
});

onMounted(async () => {
    try {
        const response = await api('/dashboard/statistics');
        stats.value = response.data;
    } catch (err) {
        error.value = err.message;
    } finally {
        loading.value = false;
    }
});
</script>
