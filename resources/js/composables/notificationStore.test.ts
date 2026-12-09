import type { NotificationChangeItem, NotificationItem } from "@/generated/types/core";
import type { NotificationChangePage, NotificationPage } from "@/generated/types/all";
import { describe, expect, it, vi } from "vitest";
import { LEASE_MILLISECONDS, NotificationRequestFailed, notificationStore } from "./notificationStore";
import type { NotificationClient } from "./notificationStore";

function pageOf(version: number, unread: number, readAt: string | null = null): NotificationPage {
    return {
        through: "1",
        version: String(version),
        unread,
        nextCursor: null,
        changesCursor: "cursor",
        items: [
            {
                id: "receipt-1",
                sequence: 1,
                readAt,
                title: "Which port?",
                target: { key: "inbox.question", id: "message-1", url: "/inbox?question=message-1", projectId: null },
            },
        ],
    };
}

function clientOf(overrides: Partial<NotificationClient>): NotificationClient {
    return {
        head: vi.fn(async () => pageOf(1, 1)),
        markRead: vi.fn(async () => pageOf(2, 0, "2026-11-22T10:00:00+00:00")),
        markTargetRead: vi.fn(async () => pageOf(2, 0, "2026-11-22T10:00:00+00:00")),
        changes: vi.fn(async () => ({
            isReset: true,
            version: "1",
            unread: 0,
            nextCursor: null,
            cursor: "c",
            changes: [],
        })),
        markAll: vi.fn(async () => pageOf(3, 0, "2026-11-22T10:00:00+00:00")),
        ...overrides,
    };
}

describe("notificationStore", () => {
    it("shows a failure and no count when the first load fails", async () => {
        const store = notificationStore(clientOf({ head: vi.fn(async () => Promise.reject(new Error("down"))) }));

        await store.refresh();

        expect(store.state.value).toBe("failed");
        expect(store.shown.value).toBeNull();
    });

    it("keeps the loaded rows when a later refresh fails, and allows no change then", async () => {
        const page = vi.fn().mockResolvedValueOnce(pageOf(1, 1)).mockRejectedValueOnce(new Error("down"));
        const store = notificationStore(clientOf({ head: page }));

        await store.refresh();
        await store.refresh();

        expect(store.state.value).toBe("refreshFailed");
        expect(store.shown.value?.unread).toBe(1);
        expect(store.canChange.value).toBe(false);
    });

    it("ignores a reply older than the snapshot it holds", async () => {
        const page = vi.fn().mockResolvedValueOnce(pageOf(5, 0)).mockResolvedValueOnce(pageOf(3, 4));
        const store = notificationStore(clientOf({ head: page }));

        await store.refresh();
        await store.refresh();

        expect(store.shown.value?.version).toBe("5");
    });

    it("hides the snapshot once its lease runs out, until a refresh answers", async () => {
        let time = 0;
        const store = notificationStore(clientOf({}), () => time);

        await store.refresh();
        time = LEASE_MILLISECONDS;
        store.confirmLease();

        expect(store.state.value).toBe("expired");
        expect(store.shown.value).toBeNull();

        await store.refresh();

        expect(store.shown.value?.unread).toBe(1);
    });

    it("keeps the snapshot while subscribed and applies the lease after losing the connection", async () => {
        let time = 0;
        const store = notificationStore(clientOf({}), () => time);

        await store.refresh();
        store.followConnection();
        time = 2 * LEASE_MILLISECONDS;
        store.confirmLease();
        expect(store.shown.value?.unread).toBe(1);

        store.loseConnection();
        time += LEASE_MILLISECONDS;
        store.confirmLease();
        expect(store.shown.value).toBeNull();
    });

    it("drops every row, count and late reply after a purge", async () => {
        let answer: (page: NotificationPage) => void = () => undefined;
        const page = vi
            .fn()
            .mockResolvedValueOnce(pageOf(1, 1))
            .mockImplementationOnce(() => new Promise<NotificationPage>((resolve) => (answer = resolve)));
        const store = notificationStore(clientOf({ head: page }));

        await store.refresh();
        const late = store.refresh();
        store.purge();
        answer(pageOf(9, 7));
        await late;

        expect(store.shown.value).toBeNull();
        expect(store.state.value).toBe("loading");
        expect(store.pending.value.size).toBe(0);
    });

    it("reads again after a lost mark and retries only while the receipt is still unread", async () => {
        const markRead = vi.fn().mockRejectedValueOnce(new NotificationRequestFailed("lost"));
        const page = vi
            .fn()
            .mockResolvedValueOnce(pageOf(1, 1))
            .mockResolvedValueOnce(pageOf(2, 0, "2026-11-22T10:00:00+00:00"));
        const store = notificationStore(clientOf({ head: page, markRead }));

        await store.refresh();
        await store.markRead("receipt-1");

        expect(markRead).toHaveBeenCalledTimes(1);
        expect(store.shown.value?.unread).toBe(0);
        expect(store.pending.value.size).toBe(0);
    });

    it("retries a lost mark once when the receipt is still unread", async () => {
        const markRead = vi
            .fn()
            .mockRejectedValueOnce(new NotificationRequestFailed("lost"))
            .mockResolvedValueOnce(pageOf(3, 0, "2026-11-22T10:00:00+00:00"));
        const store = notificationStore(clientOf({ markRead }));

        await store.refresh();
        await store.markRead("receipt-1");

        expect(markRead).toHaveBeenCalledTimes(2);
        expect(store.shown.value?.unread).toBe(0);
    });

    it("drains every changes page and presents each surviving unread arrival once", async () => {
        const created = Array.from({ length: 21 }, (_, index) => createdChange(index + 2, `r${index}`));
        const changes = vi
            .fn()
            .mockResolvedValueOnce(changePage("22", "next", "next", created.slice(0, 20)))
            .mockResolvedValueOnce(
                changePage("25", null, "done", [
                    created[20],
                    { version: "23", type: "remove" as const, receiptId: "r1" },
                    { version: "24", type: "update" as const, receiptId: "r0", item: arrival("r0", READ_AT) },
                    created[5],
                ]),
            );
        const store = notificationStore(clientOf({ changes }));
        const presented: string[][] = [];
        store.presentWith((arrivals) => presented.push(arrivals.map((item) => item.id)));

        await store.refresh();
        await store.catchUp();

        expect(changes).toHaveBeenCalledTimes(2);
        expect(changes).toHaveBeenNthCalledWith(2, "next");
        expect(presented).toHaveLength(1);
        expect(presented[0]).toHaveLength(19);
        expect(presented[0]).not.toContain("r0");
        expect(presented[0]).not.toContain("r1");
    });

    it("keeps the staged changes when a batch is lost and resumes at its cursor without a second announcement", async () => {
        const changes = vi
            .fn()
            .mockResolvedValueOnce(changePage("3", "next", "next", [createdChange(2, "a")]))
            .mockRejectedValueOnce(new NotificationRequestFailed("lost"))
            .mockResolvedValueOnce(changePage("3", null, "done", [createdChange(3, "b"), createdChange(2, "a")]))
            .mockResolvedValueOnce(changePage("3", null, "done", []));
        const store = notificationStore(clientOf({ changes }));
        const presented: string[][] = [];
        store.presentWith((arrivals) => presented.push(arrivals.map((item) => item.id)));

        await store.refresh();
        await store.catchUp();
        expect(presented).toEqual([]);
        expect(store.state.value).toBe("refreshFailed");

        await store.catchUp();
        await store.catchUp();

        expect(changes.mock.calls.map((call) => call[0])).toEqual(["cursor", "next", "next", "done"]);
        expect(presented).toEqual([["a", "b"], []]);
    });

    it("starts again from the head without announcements when the cursor is past the kept changes", async () => {
        const changes = vi
            .fn()
            .mockResolvedValueOnce(changePage("3", "next", "next", [createdChange(2, "a")]))
            .mockResolvedValueOnce({ isReset: true })
            .mockResolvedValue(changePage("9", null, "later", []));
        const fresh = { ...pageOf(9, 3), changesCursor: "fresh" };
        const head = vi.fn().mockResolvedValueOnce(pageOf(1, 1)).mockResolvedValue(fresh);
        const store = notificationStore(clientOf({ head, changes }));
        const presented: string[][] = [];
        store.presentWith((arrivals) => presented.push(arrivals.map((item) => item.id)));

        await store.refresh();
        await store.catchUp();

        expect(presented).toEqual([]);
        expect(store.shown.value?.unread).toBe(3);
        expect(store.historyRestarts.value).toBe(1);

        await store.catchUp();
        expect(changes).toHaveBeenLastCalledWith("fresh");
    });

    it("starts again from the head when the server refuses the changes cursor", async () => {
        const changes = vi.fn().mockRejectedValueOnce(new NotificationRequestFailed("refused"));
        const head = vi.fn().mockResolvedValueOnce(pageOf(1, 1)).mockResolvedValueOnce(pageOf(2, 0));
        const store = notificationStore(clientOf({ head, changes }));

        await store.refresh();
        await store.catchUp();

        expect(head).toHaveBeenCalledTimes(2);
        expect(store.state.value).toBe("loaded");
        expect(store.shown.value?.unread).toBe(0);
    });

    it("never moves the replay cursor from a head a visit brought", async () => {
        const changes = vi.fn(async () => changePage("1", null, "done", []));
        const store = notificationStore(clientOf({ changes }));

        await store.refresh();
        store.receive({ ...pageOf(4, 2), changesCursor: "later" });
        await store.catchUp();

        expect(changes).toHaveBeenCalledWith("cursor");
        expect(store.shown.value?.version).toBe("4");
    });

    it("drops a drain under way after a purge and announces nothing from it", async () => {
        let answer: (page: NotificationChangePage) => void = () => undefined;
        const changes = vi.fn(() => new Promise<NotificationChangePage>((resolve) => (answer = resolve)));
        const store = notificationStore(clientOf({ changes }));
        const presented: string[][] = [];
        store.presentWith((arrivals) => presented.push(arrivals.map((item) => item.id)));

        await store.refresh();
        const drained = store.catchUp();
        store.purge();
        answer(changePage("2", null, "done", [createdChange(2, "a")]));
        await drained;

        expect(presented).toEqual([]);
        expect(store.shown.value).toBeNull();
    });

    it("shows an older row read once its mark is taken", async () => {
        const store = notificationStore(clientOf({}));
        const older = arrival("older-row");

        await store.refresh();
        await store.markRead("older-row");

        expect(store.shownItem(older).readAt).not.toBeNull();
        expect(store.shownItem(arrival("other")).readAt).toBeNull();
    });
});

const READ_AT = "2026-11-22T10:00:00Z";

function arrival(id: string, readAt: string | null = null): NotificationItem {
    const target = { key: "run", id, url: `/runs/${id}`, projectId: null };

    return { id, sequence: 1, readAt, title: `Run ${id}`, target };
}

function createdChange(version: number, receiptId: string): NotificationChangeItem {
    return { version: String(version), type: "create", receiptId, item: arrival(receiptId) };
}

function changePage(
    version: string,
    nextCursor: string | null,
    cursor: string,
    changes: NotificationChangeItem[],
): NotificationChangePage {
    return { isReset: false, version, unread: changes.length, nextCursor, cursor, changes };
}
