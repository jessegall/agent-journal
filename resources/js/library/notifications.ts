// The shared library a domain's components import as @library/notifications: the tab's one notification snapshot, so a
// domain view that shows a notified item marks its receipt read and the bell takes the new count.
export { useNotifications } from "@/composables/useNotifications";
export { LEASE_MILLISECONDS } from "@/composables/notificationStore";
