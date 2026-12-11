<script setup lang="ts">
import { Link, usePage } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import IconButton from "@components/button/IconButton.vue";
import CountBadge from "@components/display/CountBadge.vue";
import ListPageItem from "@components/list/ListPageItem.vue";
import Popover from "@components/menu/Popover.vue";
import { showToast } from "@shared/toasts";
import type { NotificationBellPropsData } from "@generated/types/notifications";

/**
 * The notification bell in the top bar: the signed-in actor's unread count, which follows the live prop, and a list of
 * the newest notifications that opens beside it, each opening its notification, with a link to them all. Its texts
 * come from the server. A notification that arrives while the page is open shows as a toast.
 */
const page = usePage<NotificationBellPropsData>();
const bell = computed(() => page.props.notificationBell);
const unread = computed(() => page.props.unreadNotifications);
const recent = computed(() => page.props.recentNotificationItems ?? []);
const isOpen = ref(false);
const anchor = ref<InstanceType<typeof IconButton> | null>(null);
const anchorElement = computed(() => (anchor.value?.$el as HTMLElement | undefined) ?? null);
// The notifications already on screen; one that arrives later is new and shows as a toast.
const seenKeys = new Set(recent.value.map((item) => item.key));

watch(recent, (items) => {
    for (const item of items) {
        if (!seenKeys.has(item.key)) showToast(item.label);
        seenKeys.add(item.key);
    }
});

const label = computed(() => {
    if (bell.value === undefined || unread.value === undefined || unread.value === 0) {
        return bell.value?.label ?? "";
    }

    return `${bell.value.label}, ${unread.value} ${bell.value.unreadLabel}`;
});
</script>

<template>
    <template v-if="bell !== undefined">
        <IconButton
            ref="anchor"
            dense
            icon="bell"
            :label="label"
            haspopup="dialog"
            data-notification-bell
            @click="isOpen = !isOpen"
        >
            <template v-if="unread !== undefined" #badge><CountBadge :count="unread" /></template>
        </IconButton>
        <Popover v-model:open="isOpen" :label="bell.label" :anchor="anchorElement" align="right" :width="340">
            <div class="flex max-h-[420px] flex-col" data-notification-list>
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
                    >{{ bell.seeAllLabel }}</Link
                >
            </div>
        </Popover>
    </template>
</template>
