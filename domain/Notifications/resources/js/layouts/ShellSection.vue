<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import IconButton from "@components/button/IconButton.vue";
import CountBadge from "@components/display/CountBadge.vue";
import Popover from "@components/menu/Popover.vue";
import NotificationList from "../components/layout/NotificationList.vue";
import { useHealth } from "@shared/health";
import { showToast } from "@shared/toasts";
import { translate } from "@shared/translate";
import type { NotificationBellPropsData } from "@generated/types/notifications";

/**
 * The notification bell in the top bar: the signed-in actor's unread count together with the alerts on the journal's health, and a list of
 * the newest notifications that opens beside it, each opening its notification, with a link to them all. Its texts
 * come from the server. A notification that arrives while the page is open shows as a toast.
 */

// ----------[ State ]----------

const isOpen = ref(false);
const seenKeys = new Set<string>();

// ----------[ Composables ]----------

const page = usePage<NotificationBellPropsData>();
const health = useHealth();

// ----------[ Computed ]----------

const bell = computed(() => page.props.notificationBell);
const unread = computed(() => page.props.unreadNotifications);
const recent = computed(() => page.props.recentNotificationItems);

const alertCount = computed(() => health.value?.alerts.length ?? 0);
const count = computed(() => unread.value + alertCount.value);

const label = computed(() => {
    const unreadWords = unread.value === 0 ? null : `${unread.value} ${bell.value.unreadLabel}`;
    const alertWords =
        alertCount.value === 0 ? null : translate("core.frontend.shell.health.over_count", { count: alertCount.value });

    return [bell.value.label, unreadWords, alertWords].filter(Boolean).join(", ");
});

// ----------[ Watchers ]----------

watch(recent, (items) => {
    for (const item of items) {
        if (!seenKeys.has(item.key)) showToast(item.label, "info");
        seenKeys.add(item.key);
    }
});

// ----------[ Lifecycle ]----------

recent.value.forEach((item) => seenKeys.add(item.key));
</script>

<template>
    <Popover v-model:open="isOpen" :label="bell.label" align="right" :width="400">
        <template #trigger="{ toggle }">
            <IconButton dense icon="bell" :label="label" haspopup="dialog" data-notification-bell @click="toggle">
                <template #badge>
                    <CountBadge class="pointer-events-none absolute -top-1 -right-1" :count="count" />
                </template>
            </IconButton>
        </template>
        <NotificationList v-model:is-open="isOpen" :recent="recent" :bell="bell" />
    </Popover>
</template>
