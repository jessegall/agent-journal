<script setup lang="ts">
import ListPageItem from "@components/list/ListPageItem.vue";
import PanelHeader from "@components/panel/PanelHeader.vue";
import { Link } from "@inertiajs/vue3";
import type { NotificationBellPropsData } from "@generated/types/notifications";

/**
 * The newest notifications under their heading, each title in up to two lines and opening its own, with a link to them
 * all.
 */

// ----------[ Setup ]----------

defineProps<{
    recent: NonNullable<NotificationBellPropsData["recentNotificationItems"]>;
    bell: NonNullable<NotificationBellPropsData["notificationBell"]>;
}>();

const isOpen = defineModel<boolean>("isOpen", { required: true });
</script>

<template>
    <div class="flex max-h-[420px] flex-col" data-notification-list>
        <PanelHeader :title="bell.label" data-notification-list-title @close="isOpen = false" />
        <ul role="list" class="min-h-0 flex-1 overflow-y-auto">
            <template v-for="item in recent" :key="item.key">
                <li @click="isOpen = false"><ListPageItem :item="item" /></li>
            </template>
        </ul>
        <template v-if="recent.length === 0">
            <p class="px-4 py-3 text-small text-text-3">{{ bell.emptyLabel }}</p>
        </template>
        <Link
            :href="bell.href"
            class="border-t border-line px-4 py-2.5 text-small text-text-2 hover:text-text"
            @click="isOpen = false"
        >
            {{ bell.seeAllLabel }}
        </Link>
    </div>
</template>
