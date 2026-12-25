<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import CountBadge from "@components/display/CountBadge.vue";
import Popover from "@components/menu/Popover.vue";
import SidebarRow from "@components/shell/SidebarRow.vue";
import NotificationList from "../components/layout/NotificationList.vue";
import { ANCHOR_GAP } from "@/composables/fixedPosition";
import { useAppContext } from "@/framework/appContext";
import { useHealth } from "@shared/health";
import { showToast } from "@shared/toasts";
import { translate } from "@shared/translate";
import type { NotificationBellPropsData } from "@generated/types/notifications";

/**
 * Notifications as the first row of the sidebar: how many are unread, together with the alerts on the journal's health,
 * and the newest ones in a panel beside it. One that arrives while the page is open also shows as a toast.
 */

// ----------[ Setup ]----------

defineProps<{
    isMini?: boolean;
}>();

const OWN_PAGE = "notifications.index";

/**
 * From the end of the row to the panel, over the edge of the sidebar.
 */
const PANEL_GAP = 15;

// ----------[ State ]----------

const isOpen = ref(false);
const point = ref<{ x: number; y: number } | undefined>(undefined);
const seenKeys = new Set<string>();

// ----------[ Composables ]----------

const page = usePage<NotificationBellPropsData>();
const health = useHealth();
const { navigationCurrent } = useAppContext();

// ----------[ Computed ]----------

const bell = computed(() => page.props.notificationBell);
const unread = computed(() => page.props.unreadNotifications);
const recent = computed(() => page.props.recentNotificationItems);

const alertCount = computed(() => health.value?.alerts.length ?? 0);
const count = computed(() => unread.value + alertCount.value);

const isCurrent = computed(() => navigationCurrent.value.includes(OWN_PAGE));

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
        <NotificationList v-model:is-open="isOpen" :recent="recent" :bell="bell" />
    </Popover>
</template>
