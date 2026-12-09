import type { Page, VisitOptions } from "@inertiajs/core";
import type { NotificationHistoryResetData } from "@/generated/types/core";
import type { NotificationChangePage, NotificationPage } from "@/generated/types/all";
import { read, readAll, readTarget } from "@/routes/communication/notifications";
import { router, usePage } from "@inertiajs/vue3";
import { keyedPost } from "@shared/keyedPost";
import { newRequestId } from "@shared/requestId";
import { NotificationRequestFailed } from "./notificationStore";
import type { NotificationClient } from "./notificationStore";

/**
 * A visit that resolves with what its page holds: a refusal is refused, a server failure or a lost response is lost.
 */
function visitedProps<T>(visit: (options: VisitOptions) => void, pick: (props: Page["props"]) => T): Promise<T> {
    return new Promise((resolve, refuse) => {
        visit({
            preserveState: true,
            preserveScroll: true,
            onSuccess: (page) => resolve(pick(page.props)),
            onError: () => refuse(new NotificationRequestFailed("refused")),
            onHttpException: () => refuse(new NotificationRequestFailed("lost")),
            onNetworkError: () => refuse(new NotificationRequestFailed("lost")),
            onCancel: () => refuse(new NotificationRequestFailed("lost")),
        });
    });
}

/**
 * The notification head every visit carries, partial reloads included.
 */
function headOf(props: Page["props"]): NotificationPage {
    const head = props.notificationHead as NotificationPage | undefined;

    if (head === undefined) {
        throw new NotificationRequestFailed("refused");
    }

    return head;
}

/**
 * The changes after the cursor: null means the viewer may not read them, a reset that the cursor is past the kept
 * changes.
 */
function changesOf(props: Page["props"]): NotificationChangePage | NotificationHistoryResetData {
    const changes = props.notificationChanges as NotificationChangePage | NotificationHistoryResetData | null;

    if (changes === null || changes === undefined) {
        throw new NotificationRequestFailed("refused");
    }

    return changes;
}

/**
 * Posts a mark once under its request key; the redirect back reloads only the head. A refusal is refused, a response
 * that never arrived is lost.
 */
function markedThen(url: string, data: Record<string, string>): Promise<NotificationPage> {
    return new Promise((resolve, refuse) => {
        keyedPost(
            url,
            data,
            newRequestId(),
            {
                onAccepted: () => resolve(headOf(usePage().props)),
                onRefused: () => refuse(new NotificationRequestFailed("refused")),
                onUncertain: () => refuse(new NotificationRequestFailed("lost")),
            },
            ["notificationHead"],
        );
    });
}

function changesAfter(since: string): Promise<NotificationChangePage | NotificationHistoryResetData> {
    const visit = (options: VisitOptions) =>
        router.reload({ ...options, only: ["notificationChanges"], data: { since }, preserveUrl: true });

    return visitedProps(visit, changesOf);
}

/**
 * The bell's server calls, all Inertia visits: the head through a reload, the changes since a cursor as one optional
 * selected prop, and each mark as a post that comes back with the head.
 */
export const notificationReloads: NotificationClient = {
    head: () => visitedProps((options) => router.reload({ ...options, only: ["notificationHead"] }), headOf),
    changes: changesAfter,
    markRead: (receiptId) => markedThen(read.url(), { receiptId }),
    markTargetRead: (targetKey, targetId) => markedThen(readTarget.url(), { key: targetKey, id: targetId }),
    markAll: (through) => markedThen(readAll.url(), { through }),
};
