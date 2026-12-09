import type { NotificationPage } from "@/generated/types/all";
import { beforeEach, describe, expect, it, vi } from "vitest";

type Posted = { url: string; body: Record<string, string>; only: string[] };
type Outcome = { onAccepted?: () => void; onRefused?: () => void; onUncertain: () => void };

const posted: Posted[] = [];
const reloads: Record<string, unknown>[] = [];
let settle: (outcome: Outcome) => void = () => undefined;
const head: NotificationPage = {
    through: "9007199254740993",
    version: "2",
    unread: 0,
    nextCursor: null,
    changesCursor: "c",
    items: [],
};

vi.mock("@inertiajs/vue3", () => ({
    router: {
        reload: (options: Record<string, unknown> & { onSuccess: (page: unknown) => void }) => {
            reloads.push(options);
            options.onSuccess({ props: { notificationChanges: { isReset: true } } });
        },
    },
    usePage: () => ({ props: { notificationHead: head } }),
}));
vi.mock("@shared/keyedPost", () => ({
    keyedPost: (url: string, body: Record<string, string>, _key: string, outcome: Outcome, only: string[]) => {
        posted.push({ url, body, only });
        settle(outcome);
    },
}));

const { notificationReloads } = await import("./notificationReloads");
const { NotificationRequestFailed } = await import("./notificationStore");

describe("notificationReloads", () => {
    beforeEach(() => {
        posted.length = 0;
        reloads.length = 0;
    });

    it("sends Mark all with the captured through as written and reloads only the head", async () => {
        settle = (outcome) => outcome.onAccepted?.();

        const answer = await notificationReloads.markAll("9007199254740993");

        expect(posted).toEqual([
            {
                url: "/communication/notifications/read-all",
                body: { through: "9007199254740993" },
                only: ["notificationHead"],
            },
        ]);
        expect(answer).toBe(head);
    });

    it("reports a mark whose answer never arrived as lost, so the store reads again and retries", async () => {
        settle = (outcome) => outcome.onUncertain();

        await expect(notificationReloads.markRead("r1")).rejects.toEqual(new NotificationRequestFailed("lost"));
    });

    it("reads the changes as one selected prop with the cursor, keeping the address", async () => {
        const answer = await notificationReloads.changes("cursor-1");

        expect(answer).toEqual({ isReset: true });
        expect(reloads[0]).toMatchObject({
            only: ["notificationChanges"],
            data: { since: "cursor-1" },
            preserveUrl: true,
        });
    });
});
