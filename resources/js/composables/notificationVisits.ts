import type { Page, VisitOptions } from "@inertiajs/core";
import type { NotificationChangePage, NotificationPage } from "@/generated/types/all";
import { read, readAll, readTarget } from "@/routes/communication/notifications";
import { router } from "@inertiajs/vue3";
import { LoaderFailed, load, shellNotificationChanges, shellNotifications } from "@shared/loaders";
import type { LoaderAnswer } from "@shared/loaders";
import { NotificationRequestFailed } from "./notificationStore";
import type { NotificationClient } from "./notificationStore";

/**
 * The bell's answers in its store's words: an Invalid or Unavailable answer is refused, a server failure or a lost
 * answer is lost.
 */
async function replied<T>(call: Promise<LoaderAnswer<T>>): Promise<T> {
    const reply = await call.catch((failure: unknown) => {
        if (!(failure instanceof LoaderFailed)) {
            throw failure;
        }

        throw new NotificationRequestFailed(failure.status === null || failure.status >= 500 ? "lost" : "refused");
    });

    if (reply.status !== "ok") {
        throw new NotificationRequestFailed("refused");
    }

    return reply.value;
}

/**
 * The newest page a visit came back with: every page and partial reload carries the viewer's notifications.
 */
function newestOf(page: Page): NotificationPage {
    const notifications = page.props.notifications as NotificationPage | undefined;

    if (notifications === undefined) {
        throw new NotificationRequestFailed("refused");
    }

    return notifications;
}

/**
 * A visit that answers with the newest page: a refusal is refused, a server failure or a lost answer is lost.
 */
function newestAfter(visit: (options: VisitOptions) => void): Promise<NotificationPage> {
    return new Promise((resolve, refuse) => {
        visit({
            only: ["notifications"],
            preserveState: true,
            preserveScroll: true,
            onSuccess: (page) => resolve(newestOf(page)),
            onError: () => refuse(new NotificationRequestFailed("refused")),
            onHttpException: () => refuse(new NotificationRequestFailed("lost")),
            onNetworkError: () => refuse(new NotificationRequestFailed("lost")),
            onCancel: () => refuse(new NotificationRequestFailed("lost")),
        });
    });
}

/**
 * Posts a mark; the redirect back brings the newest notifications in the same visit.
 */
function markedThen(url: string, data: Record<string, string | number>): Promise<NotificationPage> {
    return newestAfter((options) => router.post(url, data, options));
}

/**
 * The newest page, or an older one by its cursor.
 */
function pageAt(cursor: string | null): Promise<NotificationPage> {
    if (cursor === null) {
        return newestAfter((options) => router.reload(options));
    }

    return replied(load(shellNotifications, { cursor }));
}

/**
 * The bell's server calls: the newest page through Inertia's own reload, an older page and the changes since a cursor
 * through the shell's loaders, and each mark as a post that comes back with the newest page.
 */
export const notificationVisits: NotificationClient = {
    page: pageAt,
    changes: (cursor) => replied(load(shellNotificationChanges, { since: cursor })),
    markRead: (receiptId) => markedThen(read.url(), { receiptId }),
    markTargetRead: (targetKey, targetId) => markedThen(readTarget.url(), { key: targetKey, id: targetId }),
    markAll: (through) => markedThen(readAll.url(), { through: Number(through) }),
};
