<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import CountBadge from "@components/display/CountBadge.vue";
import Popover from "@components/menu/Popover.vue";
import SidebarRow from "@components/shell/SidebarRow.vue";
import NotificationList from "../components/layout/NotificationList.vue";
import { useBellEntries } from "../composables/useBellEntries";
import { ANCHOR_GAP } from "@shared/fixedPosition";
import { showToast } from "@shared/toasts";
import { translate } from "@shared/translate";
import type { NotificationBellPropsData } from "@generated/types/notifications";

/**
 * Notifications as the first row of the sidebar: how many are unread, together with the alerts on the journal's health,
 * and those alerts and the newest ones in a panel beside it. One that arrives while the page is open also shows as a toast.
 */

// ----------[ Setup ]----------

defineProps<{
    isMini?: boolean;
}>();

const NOTIFICATIONS_ROUTE = "notifications.index";
const PANEL_GAP = 15;

// ----------[ State ]----------

const isOpen = ref(false);
const point = ref<{ x: number; y: number } | undefined>(undefined);
const seenKeys = new Set<string>();

// ----------[ Composables ]----------

const page = usePage<NotificationBellPropsData>();
const { alerts, notifications, unread, count } = useBellEntries();

// ----------[ Computed ]----------

const bell = computed(() => page.props.notificationBell);
const isCurrent = computed(() => page.props.navigationCurrent.includes(NOTIFICATIONS_ROUTE));

const label = computed(() => {
    const unreadWords = unread.value === 0 ? null : `${unread.value} ${bell.value.unreadLabel}`;
    const over = alerts.value.length;
    const alertWords = over === 0 ? null : translate("core.frontend.shell.health.over_count", { count: over });

    return [bell.value.label, unreadWords, alertWords].filter(Boolean).join(", ");
});

// ----------[ Watchers ]----------

watch(notifications, (items) => {
    for (const item of items) {
        if (!seenKeys.has(item.key)) showToast(item.label, "info");
        seenKeys.add(item.key);
    }
});

// ----------[ Lifecycle ]----------

notifications.value.forEach((item) => seenKeys.add(item.key));

// ----------[ Methods ]----------

function openBeside(event: MouseEvent): void {
    const row = (event.currentTarget as HTMLElement).getBoundingClientRect();

    point.value = { x: row.right + PANEL_GAP, y: row.top - 2 * ANCHOR_GAP };
    isOpen.value = !isOpen.value;
}
</script>

<template>
    <Popover v-model:open="isOpen" :label="bell.label" :point="point" :width="400" raised sheet-on-phone>
        <template #trigger>
            <SidebarRow
                icon="bell"
                :label="bell.label"
                :is-mini="isMini"
                :is-held="isOpen"
                :is-current="isCurrent"
                :aria-label="label"
                :aria-expanded="isOpen"
                aria-haspopup="dialog"
                data-notification-bell
                @click="openBeside"
            >
                <CountBadge
                    :count="count"
                    :class="{ 'pointer-events-none absolute -top-[3px] -right-[5px] ring-2 ring-side': isMini }"
                />
            </SidebarRow>
        </template>
        <NotificationList v-model:is-open="isOpen" :bell="bell" />
    </Popover>
</template>
