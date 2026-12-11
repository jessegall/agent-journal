<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { computed } from "vue";
import IconButton from "@components/button/IconButton.vue";
import CountBadge from "@components/display/CountBadge.vue";
import type { NotificationBellPropsData } from "@generated/types/notifications";

/**
 * The notification bell in the top bar: the signed-in actor's unread count, which follows the live prop and shows once
 * it has arrived, and a link to the notifications page. Its texts come from the server.
 */
const page = usePage<NotificationBellPropsData>();
const bell = computed(() => page.props.notificationBell);
const unread = computed(() => page.props.unreadNotifications);
const label = computed(() => {
    if (bell.value === undefined || unread.value === undefined || unread.value === 0) {
        return bell.value?.label ?? "";
    }

    return `${bell.value.label}, ${unread.value} ${bell.value.unreadLabel}`;
});
</script>

<template>
    <template v-if="bell !== undefined">
        <IconButton dense icon="bell" :label="label" :href="bell.href" data-notification-bell>
            <template v-if="unread !== undefined" #badge><CountBadge :count="unread" /></template>
        </IconButton>
    </template>
</template>
