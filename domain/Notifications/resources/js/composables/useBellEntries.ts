import { usePage } from "@inertiajs/vue3";
import { computed, type ComputedRef } from "vue";
import { isRemoved } from "@shared/askedActions";
import { useHealth } from "@shared/health";
import type { HealthAlertItemData, ListPageItemData } from "@generated/types/core";
import type { NotificationBellPropsData } from "@generated/types/notifications";
import { isOpeningNotification } from "./openNotification";

/**
 * What the bell stands for: the open alerts on the journal's health and the notifications, and the number counted from
 * those same two lists. A notification being opened counts as read.
 */
export function useBellEntries(): {
    alerts: ComputedRef<readonly HealthAlertItemData[]>;
    notifications: ComputedRef<ListPageItemData[]>;
    unread: ComputedRef<number>;
    count: ComputedRef<number>;
} {
    const page = usePage<NotificationBellPropsData>();
    const health = useHealth();

    const alerts = computed(() => health.value?.alerts ?? []);
    const notifications = computed(() =>
        page.props.recentNotificationItems
            .filter((item) => !isRemoved(item.key))
            .map((item) => (isOpeningNotification(item.key) ? { ...item, isUnread: false } : item)),
    );
    const unread = computed(() => notifications.value.filter((item) => item.isUnread).length);
    const count = computed(() => alerts.value.length + unread.value);

    return { alerts, notifications, unread, count };
}
