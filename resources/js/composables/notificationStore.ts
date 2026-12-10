import type { NotificationChangeItem, NotificationHistoryResetData, NotificationItem } from "@/generated/types/core";
import type { NotificationChangePage, NotificationPage } from "@/generated/types/all";
import { computed, ref, shallowRef } from "vue";
import type { ComputedRef, Ref } from "vue";
import { drain, endRun, replayRun } from "@shared/replayDrain";
import type { ReplayBatch, ReplayOps, ReplayRun } from "@shared/replayDrain";

/**
 * How long a snapshot may show after its last successful authorization; after it the bell hides what it shows
 * until a refresh answers.
 */
export const LEASE_MILLISECONDS = 30_000;

/**
 * The pending key of a Mark all under way.
 */
export const MARK_ALL = "all";

/**
 * Why a notification request failed: the server refused it, or its answer never arrived, so only a later read can
 * say whether it took effect.
 */
export type NotificationFailure = "refused" | "lost";

export class NotificationRequestFailed extends Error {
    constructor(public readonly failure: NotificationFailure) {
        super(`The notification request was ${failure}.`);
    }
}

/**
 * The server calls the store makes; each answers or throws NotificationRequestFailed.
 */
export type NotificationClient = {
    head(): Promise<NotificationPage>;
    markRead(receiptId: string): Promise<NotificationPage>;
    markTargetRead(targetKey: string, targetId: string): Promise<NotificationPage>;
    changes(since: string): Promise<NotificationChangePage | NotificationHistoryResetData>;
    markAll(through: string): Promise<NotificationPage>;
};

/**
 * What the bell renders: still loading, the first load failed, a snapshot is loaded, a refresh failed with the
 * last snapshot kept, or the lease ran out.
 */
export type NotificationLoadState = "loading" | "failed" | "loaded" | "refreshFailed" | "expired";

/**
 * The replay's staged changes: the newest change of each receipt.
 */
type StagedChanges = Map<string, NotificationChangeItem>;

type ReceiptRun = ReplayRun<NotificationChangeItem, StagedChanges>;

export type NotificationStore = {
    state: Ref<NotificationLoadState>;
    // The head the bell may show now: none while loading, after a failed first load or past the lease.
    shown: ComputedRef<NotificationPage | null>;
    // Raised whenever the visible history must start again from the head: a reset or a purge.
    historyRestarts: Ref<number>;
    // The row as the head and the marks of this tab know it.
    shownItem(item: NotificationItem): NotificationItem;
    pending: Ref<ReadonlySet<string>>;
    canChange: ComputedRef<boolean>;
    refresh(): Promise<void>;
    // Takes the head a visit brought with it, as every page and partial reload does.
    receive(page: NotificationPage): void;
    markRead(receiptId: string): Promise<void>;
    markTargetRead(targetKey: string, targetId: string): Promise<void>;
    // Marks every unread receipt up to the shown list's watermark read; later arrivals stay unread.
    markAll(): Promise<void>;
    // Drains the changes after the committed cursor and presents the surviving unread arrivals once.
    catchUp(): Promise<void>;
    presentWith(present: (arrivals: NotificationItem[]) => void): void;
    confirmLease(): void;
    followConnection(): void;
    loseConnection(): void;
    purge(): void;
};

/**
 * One tab's notification snapshot for the signed-in actor: a reply older than the held version, or started before a
 * purge, is dropped; a snapshot older than its lease hides; a mark whose answer was lost reads again and retries only
 * while the receipt is still unread, so the count falls once. Only the replay moves the replay cursor.
 */
export function notificationStore(client: NotificationClient, now: () => number = Date.now): NotificationStore {
    const state = ref<NotificationLoadState>("loading");
    const snapshot = shallowRef<NotificationPage | null>(null);
    const pending = ref<ReadonlySet<string>>(new Set());
    const historyRestarts = ref(0);
    const markedRead = shallowRef<ReadonlyMap<string, string>>(new Map());
    let generation = 0;
    let authorizedAt = 0;
    let isConnected = false;
    let run: ReceiptRun | null = null;
    let presentArrivals: (arrivals: NotificationItem[]) => void = () => undefined;

    const shown = computed(() => (state.value === "loaded" || state.value === "refreshFailed" ? snapshot.value : null));
    const canChange = computed(() => state.value === "loaded");

    /**
     * Takes a head the server sent; the first accepted head of a generation seeds the replay cursor, later heads move
     * only the count and rows.
     */
    function take(page: NotificationPage, startedIn: number): void {
        if (startedIn !== generation) {
            return;
        }

        authorizedAt = now();

        if (snapshot.value === null || BigInt(page.version) >= BigInt(snapshot.value.version)) {
            snapshot.value = page;
            run ??= page.changesCursor === null ? null : replayRun(page.changesCursor, new Map());
        }

        state.value = "loaded";
    }

    function failed(startedIn: number): void {
        if (startedIn !== generation) {
            return;
        }

        state.value = snapshot.value === null ? "failed" : "refreshFailed";
    }

    async function refresh(): Promise<void> {
        const startedIn = generation;

        try {
            take(await client.head(), startedIn);
        } catch {
            failed(startedIn);
        }
    }

    function setPending(id: string, isPending: boolean): void {
        const next = new Set(pending.value);

        if (isPending) {
            next.add(id);
        } else {
            next.delete(id);
        }

        pending.value = next;
    }

    /**
     * Whether the snapshot shows the target's receipt read; a target outside the snapshot may still be unread.
     */
    function isTargetRead(targetKey: string, targetId: string): boolean {
        return (
            snapshot.value?.items.some(
                (item) => item.target?.key === targetKey && item.target.id === targetId && item.readAt !== null,
            ) ?? false
        );
    }

    function isStillUnread(receiptId: string): boolean {
        return snapshot.value?.items.some((item) => isUnreadReceipt(item, receiptId)) ?? false;
    }

    /**
     * A row outside the head takes its read state from the head's next read; until then a mark the server took shows
     * it read.
     */
    function shownItem(item: NotificationItem): NotificationItem {
        const inHead = snapshot.value?.items.find((headItem) => headItem.id === item.id);
        const readAt = markedRead.value.get(item.id);

        if (inHead !== undefined) {
            return inHead;
        }

        return readAt === undefined || item.readAt !== null ? item : { ...item, readAt };
    }

    function rememberRead(receiptId: string): void {
        markedRead.value = new Map([...markedRead.value, [receiptId, new Date(now()).toISOString()]]);
    }

    async function mark(id: string, send: () => Promise<NotificationPage>, isUnread: () => boolean): Promise<void> {
        const startedIn = generation;
        setPending(id, true);

        try {
            take(await send(), startedIn);
        } catch (error) {
            // A refused mark changed nothing: the reader holds no such receipt, so the snapshot stands as it is.
            if (error instanceof NotificationRequestFailed && error.failure === "lost") {
                await refresh();

                if (startedIn === generation && isUnread()) {
                    await send()
                        .then((page) => take(page, startedIn))
                        .catch(() => undefined);
                }
            }
        } finally {
            if (startedIn === generation) {
                setPending(id, false);
            }
        }
    }

    async function readBatch(cursor: string): Promise<ReplayBatch<NotificationChangeItem>> {
        const page = await client.changes(cursor);

        if (page.isReset || !("changes" in page)) {
            return { reset: true };
        }

        const next = page.nextCursor ?? page.cursor;

        return { reset: false, changes: page.changes, next, more: page.nextCursor !== null, upper: page.version };
    }

    /**
     * A reset replaces the count and the visible receipts from the head and announces nothing it missed.
     */
    async function reseed(ended: ReceiptRun): Promise<void> {
        if (run === ended) {
            run = null;
        }

        await refresh();
        historyRestarts.value++;
    }

    /**
     * The surviving arrivals the drain saw, unread and still visible to the reader, in the order they arrived.
     */
    function commit(staged: StagedChanges): NotificationItem[] {
        const arrivals = [...staged.values()]
            .filter((change) => change.type === "create" && change.item !== undefined && change.item.readAt === null)
            .map((change) => change.item as NotificationItem);
        staged.clear();

        return arrivals;
    }

    const receiptReplay: ReplayOps<NotificationChangeItem, StagedChanges, NotificationItem[]> = {
        readBatch,
        reseed,
        reduce: stageChanges,
        commit,
        present: (arrivals) => presentArrivals(arrivals),
    };

    /**
     * Drains the changes after the committed cursor, then reads the head for the count. A lost batch keeps its staged
     * changes and is read again from its working cursor by the next catch up; a refused cursor starts again from the
     * head, as a reset does.
     */
    async function catchUp(): Promise<void> {
        const startedIn = generation;
        const current = run;

        if (current === null) {
            await refresh();

            return;
        }

        try {
            await drain(current, receiptReplay);
        } catch (error) {
            if (error instanceof NotificationRequestFailed && error.failure === "refused") {
                endRun(current);
                await reseed(current);

                return;
            }

            failed(startedIn);

            return;
        }

        if (startedIn === generation) {
            await refresh();
        }
    }

    function confirmLease(): void {
        if (!isConnected && snapshot.value !== null && now() - authorizedAt >= LEASE_MILLISECONDS) {
            state.value = "expired";
        }
    }

    function purge(): void {
        generation++;

        if (run !== null) {
            endRun(run);
        }

        run = null;
        snapshot.value = null;
        markedRead.value = new Map();
        pending.value = new Set();
        authorizedAt = 0;
        isConnected = false;
        state.value = "loading";
        historyRestarts.value++;
    }

    return {
        state,
        shown,
        historyRestarts,
        shownItem,
        pending,
        canChange,
        refresh,
        receive: (page) => take(page, generation),
        markRead: async (receiptId) => {
            const startedIn = generation;
            await mark(
                receiptId,
                () => client.markRead(receiptId),
                () => isStillUnread(receiptId),
            );

            if (startedIn === generation && state.value === "loaded") {
                rememberRead(receiptId);
            }
        },
        markAll: async () => {
            const through = snapshot.value?.through;

            if (through === undefined || through === null) {
                return;
            }

            await mark(
                MARK_ALL,
                () => client.markAll(through),
                () => snapshot.value !== null && snapshot.value.unread > 0,
            );
        },
        markTargetRead: (targetKey, targetId) =>
            mark(
                `${targetKey}:${targetId}`,
                () => client.markTargetRead(targetKey, targetId),
                () => !isTargetRead(targetKey, targetId),
            ),
        catchUp,
        presentWith(present) {
            presentArrivals = present;
        },
        confirmLease,
        followConnection() {
            isConnected = true;
        },
        loseConnection() {
            if (isConnected) authorizedAt = now();
            isConnected = false;
        },
        purge,
    };
}

/**
 * Stages each change once: a change already staged at the same or a newer version for its receipt is dropped.
 */
function stageChanges(staged: StagedChanges, changes: NotificationChangeItem[]): void {
    for (const change of changes) {
        const held = staged.get(change.receiptId);

        if (held === undefined || BigInt(change.version) > BigInt(held.version)) {
            staged.set(change.receiptId, mergedChange(held, change));
        }
    }
}

/**
 * A receipt created in this drain stays an arrival when it is updated later in the same drain.
 */
function mergedChange(
    held: NotificationChangeItem | undefined,
    change: NotificationChangeItem,
): NotificationChangeItem {
    const isUpdatedArrival = held?.type === "create" && change.type === "update";

    return isUpdatedArrival ? { ...change, type: "create" } : change;
}

/**
 * Whether the item is the receipt named and the viewer has not read it yet.
 */
function isUnreadReceipt(item: NotificationItem, receiptId: string): boolean {
    return item.id === receiptId && item.readAt === null;
}
