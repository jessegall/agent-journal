<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import IconButton from "@components/button/IconButton.vue";
import CountBadge from "@components/display/CountBadge.vue";
import Popover from "@components/menu/Popover.vue";
import NotificationList from "../components/layout/NotificationList.vue";
import { showToast } from "@shared/toasts";
import type { NotificationBellPropsData } from "@generated/types/notifications";

/**
 * The notification bell in the top bar: the signed-in actor's unread count, which follows the live prop, and a list of
 * the newest notifications that opens beside it, each opening its notification, with a link to them all. Its texts
 * come from the server. A notification that arrives while the page is open shows as a toast.
 */

// ----------[ State ]----------

const isOpen = ref(false);
const seenKeys = new Set<string>();

// ----------[ Composables ]----------

const page = usePage<NotificationBellPropsData>();

// ----------[ Computed ]----------

const bell = computed(() => page.props.notificationBell);
const unread = computed(() => page.props.unreadNotifications);
const recent = computed(() => page.props.recentNotificationItems ?? []);

const label = computed(() => {
    if (bell.value === undefined || unread.value === undefined || unread.value === 0) {
        return bell.value?.label ?? "";
    }

    return `${bell.value.label}, ${unread.value} ${bell.value.unreadLabel}`;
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
    <template v-if="bell">
        <Popover v-model:open="isOpen" :label="bell.label" align="right" :width="400">
            <template #trigger="{ toggle }">
                <IconButton dense icon="bell" :label="label" haspopup="dialog" data-notification-bell @click="toggle">
                    <template v-if="unread !== undefined" #badge>
                        <CountBadge class="pointer-events-none absolute -top-1 -right-1" :count="unread" />
                    </template>
                </IconButton>
            </template>
            <NotificationList v-model:is-open="isOpen" :recent="recent" :bell="bell" />
        </Popover>
    </template>
</template>
