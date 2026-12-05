import type { VisitOptions } from "@inertiajs/core";
import type { NotificationChangePage, NotificationPage } from "@/types/generated";
import { read, readAll, readTarget } from "@/routes/communication/notifications";
import { router } from "@inertiajs/vue3";
import { LoaderFailed, load, loadAfter, shellNotificationChanges, shellNotifications } from "@shared/loaders";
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
 * Posts a mark; the redirect back answers the newest notifications in the same visit.
 */
function markedThen(url: string, data: Record<string, string | number>): Promise<NotificationPage> {
    return replied(
        loadAfter(shellNotifications, { cursor: null }, (options: VisitOptions) => router.post(url, data, options)),
    );
}

/**
 * The bell's server calls through the shell's loaders: a page by its cursor, the changes since a cursor, and each mark
 * as a post that comes back with the newest page.
 */
export const notificationVisits: NotificationClient = {
    page: (cursor) => replied(load(shellNotifications, { cursor })),
    changes: (cursor) => replied(load(shellNotificationChanges, { since: cursor })),
    markRead: (receiptId) => markedThen(read.url(), { receiptId }),
    markTargetRead: (targetKey, targetId) => markedThen(readTarget.url(), { key: targetKey, id: targetId }),
    markAll: (through) => markedThen(readAll.url(), { through: Number(through) }),
};
