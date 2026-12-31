<script setup lang="ts">
import { vAutoAnimate } from "@formkit/auto-animate/vue";
import ListPageItem from "@components/list/ListPageItem.vue";
import PanelHeader from "@components/panel/PanelHeader.vue";
import { Link } from "@inertiajs/vue3";
import { LIST_MOTION } from "@shared/listMotion";
import type { ListPageItemData } from "@generated/types/core";
import type { NotificationBellPropsData } from "@generated/types/notifications";
import { useBellEntries } from "../../composables/useBellEntries";
import { openNotification } from "../../composables/openNotification";
import NotificationAlerts from "./NotificationAlerts.vue";

/**
 * The open alerts and then the newest and the unread notifications under their heading, each title in up to two lines
 * and opening its own, with a link to them all. Opening a notification marks it read; opening the panel alone does not.
 */

// ----------[ Setup ]----------

defineProps<{
    bell: NotificationBellPropsData["notificationBell"];
}>();

const isOpen = defineModel<boolean>("isOpen", { required: true });

// ----------[ Composables ]----------

const { alerts, notifications } = useBellEntries();

// ----------[ Methods ]----------

/** Marks the notification read when it is opened, and closes the panel when it leads somewhere. */
function openItem(event: MouseEvent, item: ListPageItemData): void {
    openNotification(event, item);

    if (item.href !== null) isOpen.value = false;
}
</script>

<template>
    <div class="flex max-h-[420px] flex-col" data-notification-list>
        <PanelHeader :title="bell.label" data-notification-list-title @close="isOpen = false" />
        <div class="min-h-0 flex-1 overflow-y-auto" scroll-region>
            <div @click="isOpen = false"><NotificationAlerts /></div>
            <ul v-auto-animate="LIST_MOTION" role="list">
                <template v-for="item in notifications" :key="item.key">
                    <li @click.capture="openItem($event, item)"><ListPageItem :item="item" /></li>
                </template>
            </ul>
            <template v-if="notifications.length === 0 && alerts.length === 0">
                <p class="px-4 py-3 text-small text-text-3">{{ bell.emptyLabel }}</p>
            </template>
        </div>
        <Link
            :href="bell.href"
            class="border-t border-line px-4 py-2.5 text-small text-text-2 hover:text-text"
            @click="isOpen = false"
        >
            {{ bell.seeAllLabel }}
        </Link>
    </div>
</template>
