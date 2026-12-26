<template>
    <div class="min-h-screen">
        <header class="bg-brand text-white shadow">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-4">
                <div>
                    <p class="text-lg font-semibold">Ticket Management</p>
                    <p class="text-sm text-blue-100">Two-level approval workflow</p>
                    <p v-if="user" class="text-xs text-blue-100">{{ user.name }} · {{ user.role }}</p>
                </div>
                <nav v-if="user" class="flex flex-wrap items-center gap-3 text-sm">
                    <button class="rounded px-3 py-1 hover:bg-white/10" @click="view = 'dashboard'">Dashboard</button>
                    <button class="rounded px-3 py-1 hover:bg-white/10" @click="view = 'tickets'">Tickets</button>
                    <button v-if="isAdmin" class="rounded px-3 py-1 hover:bg-white/10" @click="view = 'approvals'">Approvals</button>
                    <button v-if="isLevel2" class="rounded px-3 py-1 hover:bg-white/10" @click="view = 'failed-deliveries'">Failed deliveries</button>
                    <button class="rounded px-3 py-1 hover:bg-white/10" @click="openNotifications">
                        Notifications
                        <span v-if="unreadCount" class="ml-1 rounded-full bg-white px-2 py-0.5 text-xs text-brand">{{ unreadCount }}</span>
                    </button>
                    <button class="rounded bg-white/15 px-3 py-1" @click="toggleDir">{{ dir === 'rtl' ? 'LTR' : 'RTL' }}</button>
                    <button class="rounded bg-white px-3 py-1 text-brand" @click="logout">Logout</button>
                </nav>
            </div>
        </header>

        <main class="mx-auto max-w-6xl px-4 py-6">
            <AuthPanel v-if="!user" @authenticated="onAuthenticated" />
            <DashboardPanel v-else-if="view === 'dashboard'" :user="user" />
            <TicketsPanel v-else-if="view === 'tickets'" :user="user" />
            <ApprovalsPanel v-else-if="view === 'approvals'" :user="user" />
            <FailedDeliveriesPanel v-else-if="view === 'failed-deliveries'" />
            <NotificationsPanel v-else @updated="unreadCount = $event" />
        </main>
    </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import AuthPanel from './modules/auth/AuthPanel.vue';
import DashboardPanel from './modules/dashboard/DashboardPanel.vue';
import TicketsPanel from './modules/tickets/TicketsPanel.vue';
import ApprovalsPanel from './modules/approvals/ApprovalsPanel.vue';
import FailedDeliveriesPanel from './modules/deliveries/FailedDeliveriesPanel.vue';
import NotificationsPanel from './modules/notifications/NotificationsPanel.vue';
import { api, getToken, setToken } from './shared/services/api';

const user = ref(null);
const view = ref('dashboard');
const unreadCount = ref(0);
const dir = ref(document.documentElement.getAttribute('dir') || 'ltr');

const isAdmin = computed(() => user.value && user.value.role !== 'USER');
const isLevel2 = computed(() => user.value && user.value.role === 'ADMIN_LEVEL_2');

function toggleDir() {
    dir.value = dir.value === 'rtl' ? 'ltr' : 'rtl';
    document.documentElement.setAttribute('dir', dir.value);
}

async function refreshUnreadCount() {
    if (!user.value) {
        unreadCount.value = 0;
        return;
    }

    try {
        const response = await api('/notifications');
        unreadCount.value = response.data.unread_count ?? 0;
    } catch (error) {
        unreadCount.value = 0;
    }
}

function openNotifications() {
    view.value = 'notifications';
}

async function onAuthenticated(payload) {
    setToken(payload.token);
    user.value = payload.user;
    view.value = 'dashboard';
    await refreshUnreadCount();
}

async function logout() {
    try {
        await api('/logout', { method: 'POST' });
    } catch (error) {
        // Token may already be invalid.
    }
    setToken(null);
    user.value = null;
    unreadCount.value = 0;
}

watch(view, () => {
    refreshUnreadCount();
});

onMounted(async () => {
    if (!getToken()) {
        return;
    }

    try {
        const response = await api('/profile');
        user.value = response.data;
        await refreshUnreadCount();
    } catch (error) {
        setToken(null);
    }
});
</script>
