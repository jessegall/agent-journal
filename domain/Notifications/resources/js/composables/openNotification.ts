import { router } from "@inertiajs/vue3";
import { reactive } from "vue";
import type { ListPageItemData } from "@/generated/types/core";

/** The notifications whose opening is on its way: the number and the row show them read until the server answers. */
const opening = reactive(new Set<string>());

/** Whether the notification is being opened now, so that it already counts as read. */
export function isOpeningNotification(key: string): boolean {
    return opening.has(key);
}

/**
 * Marks an unread notification read when it is clicked, then visits its address. A click with a modifier, such as a new
 * tab, only marks it, and the browser opens the address. Nothing is marked for an item without an open action.
 */
export function openNotification(event: MouseEvent, item: ListPageItemData): void {
    const action = item.openAction;

    if (action === null || action.href === null || opening.has(item.key)) return;

    const visitsAddress = event.button === 0 && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey;

    opening.add(item.key);

    if (visitsAddress) {
        event.preventDefault();
        event.stopPropagation();
    }

    router.visit(action.href, {
        method: "post",
        preserveScroll: true,
        preserveState: true,
        async: true,
        onFinish: () => {
            opening.delete(item.key);

            if (visitsAddress && item.href !== null) router.visit(item.href, { preserveScroll: true });
        },
    });
}
