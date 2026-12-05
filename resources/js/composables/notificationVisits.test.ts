import { describe, expect, it, vi } from "vitest";

type Sent = { loader: { key: string }; input: unknown };

const loads: Sent[] = [];
type VisitAnswer = { onSuccess?: (page: unknown) => void; onError?: () => void; onNetworkError?: () => void };

const posts: Array<{ url: string; data: unknown; options: VisitAnswer }> = [];
const reloads: VisitAnswer[] = [];
const answers: unknown[] = [];
// How the next visit ends: the props of its page, a refusal, or a lost answer.
const visitEndings: Array<{ notifications: unknown } | "refused" | "lost"> = [];

function endVisit(options: VisitAnswer): void {
    const ending = visitEndings.shift();

    if (ending === "refused") options.onError?.();
    else if (ending === "lost") options.onNetworkError?.();
    else options.onSuccess?.({ props: ending });
}

vi.mock("@inertiajs/vue3", () => ({
    router: {
        post: (url: string, data: unknown, options: VisitAnswer) => {
            posts.push({ url, data, options });
            endVisit(options);
        },
        reload: (options: VisitAnswer) => {
            reloads.push(options);
            endVisit(options);
        },
    },
}));
vi.mock("@/routes/communication/notifications", () => ({
    read: { url: () => "/communication/notifications/read" },
    readAll: { url: () => "/communication/notifications/read-all" },
    readTarget: { url: () => "/communication/notifications/read-target" },
}));
vi.mock("@shared/loaders", () => {
    class LoaderFailed extends Error {
        constructor(public readonly status: number | null) {
            super("failed");
        }
    }

    const answer = () => {
        const next = answers.shift();

        return next instanceof Error ? Promise.reject(next) : Promise.resolve(next);
    };

    return {
        LoaderFailed,
        shellNotifications: { key: "shell.notifications", replyKey: "load_shell_notifications" },
        shellNotificationChanges: { key: "shell.notification-changes", replyKey: "load_shell_notification_changes" },
        load: (loader: { key: string }, input: unknown) => {
            loads.push({ loader, input });

            return answer();
        },
    };
});

const { notificationVisits } = await import("./notificationVisits");
const { NotificationRequestFailed } = await import("./notificationStore");

describe("notificationVisits", () => {
    it("reads a page by its cursor and the changes since a cursor through the shell loaders", async () => {
        answers.push({ status: "ok", value: { items: [] } }, { status: "ok", value: { changes: [] } });

        await expect(notificationVisits.page("cursor-2")).resolves.toEqual({ items: [] });
        await expect(notificationVisits.changes("cursor-3")).resolves.toEqual({ changes: [] });
        expect(loads[0]).toEqual({
            loader: expect.objectContaining({ key: "shell.notifications" }),
            input: { cursor: "cursor-2" },
        });
        expect(loads[1]).toEqual({
            loader: expect.objectContaining({ key: "shell.notification-changes" }),
            input: { since: "cursor-3" },
        });
    });

    it("reads the newest page with a reload that asks for the notifications alone", async () => {
        visitEndings.push({ notifications: { unread: 2 } });

        await expect(notificationVisits.page(null)).resolves.toEqual({ unread: 2 });
        expect(reloads[0]).toMatchObject({ only: ["notifications"] });
    });

    it("marks by a post whose redirect brings the newest page, and settles a refusal and a lost answer", async () => {
        visitEndings.push({ notifications: { unread: 0 } }, "refused", "lost");

        await expect(notificationVisits.markAll("41")).resolves.toEqual({ unread: 0 });
        await expect(notificationVisits.markRead("receipt-1")).rejects.toEqual(
            new NotificationRequestFailed("refused"),
        );
        await expect(notificationVisits.markTargetRead("ask", "ask-1")).rejects.toEqual(
            new NotificationRequestFailed("lost"),
        );
        expect(posts[0]).toMatchObject({
            url: "/communication/notifications/read-all",
            data: { through: 41 },
            options: { only: ["notifications"] },
        });
    });
});
