import { useHttp } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, onMounted, ref, shallowRef, watch, type Ref } from "vue";
import type { MissedReplyData } from "@generated/types/chat";
import { read as readMessages } from "@generated/routes/chats";
import { useViewerEvent } from "@shared/useViewerEvent";
import type { ChatEntry } from "../chatEntries";
import { useConversationHost } from "../conversationHost";
import { DELIVERY_SHOWN, type DeliveryShown } from "../deliveryShown";
import { MESSAGE_SHOWN, type MessageShown } from "../messageShown";
import { useArrivals } from "./useArrivals";

/** For how long a reply stands on the screen before it counts as seen, in milliseconds. */
const SEEN_AFTER = 600;

/** How far a reply reaches into the list, and its start may stand above it, to count as on the screen, in pixels. */
const EDGE = 48;

/** How far a reply may move while it still stands, as a part of the height of the list. */
const STANDING_DISTANCE = 0.5;

interface MissedReplyOptions {
    chatKey: () => string;
    entries: () => readonly ChatEntry[];
    missedReplies: () => readonly MissedReplyData[];
    list: Ref<HTMLElement | null>;
}

/** Where a reply stands for the reader: above what the list shows, below it, or in it. */
export type ReplyPlace = "above" | "below" | "shown";

export type PlacedReply = MissedReplyData & { place: ReplyPlace };

/** Since when a reply stands on the screen, and at which height. */
type StandingReply = { since: number; top: number };

/**
 * The replies the reader missed: where each stands, and which were on the screen. One whose start stood in the list for
 * a moment while the page was visible is read, and those are told together. One that only slides past, as when the list
 * scrolls by itself, stays missed.
 */
export function useMissedReplies({ chatKey, entries, missedReplies, list }: MissedReplyOptions) {
    const reading = useHttp<{ messages: string[] }>({ messages: [] });
    const seenIds = ref<ReadonlySet<string>>(new Set());
    const lastSeenIds = ref<ReadonlySet<string>>(new Set());
    const arrivedIds = ref<ReadonlySet<string>>(new Set());
    const placed = shallowRef<readonly PlacedReply[]>([]);
    const standing = new Map<string, StandingReply>();
    let timer: number | undefined;
    let frame: number | undefined;

    const arrived = useArrivals<MissedReplyData>(useConversationHost().nameOf("missedReplies"), missedReplies);
    const known = computed(() => {
        const arrivedIds = arrived.value.map(({ id }) => id);
        const before = missedReplies().filter(({ id }) => !arrivedIds.includes(id));

        return [...before, ...arrived.value].sort((one, other) => (one.position < other.position ? -1 : 1));
    });
    const left = computed(() => known.value.filter(({ id }) => !seenIds.value.has(id)));
    const missed = computed(() => placed.value.filter(({ place }) => place !== "shown"));
    const hasArrived = computed(() =>
        missed.value.some(({ id, place }) => place === "below" && arrivedIds.value.has(id)),
    );
    const newIds = computed<ReadonlySet<string>>(
        () => new Set([...left.value.map(({ id }) => id), ...lastSeenIds.value]),
    );

    function placeOf({ id, position }: MissedReplyData): ReplyPlace {
        const reply = document.getElementById(`message-${id}`);
        const box = list.value?.getBoundingClientRect();

        // The ids of other lines, such as a process card, tell no time, so its position says on which side one stands that
        // is not on the page.
        if (reply === null || box === undefined) return position < (entries()[0]?.position ?? "") ? "above" : "below";

        const { top, bottom } = reply.getBoundingClientRect();
        // The reader watched one that came in being written, so its end is enough.
        const isAbove = arrivedIds.value.has(id) ? bottom <= box.top + EDGE : top < box.top - EDGE;

        if (isAbove) return "above";

        return top >= box.bottom - EDGE ? "below" : "shown";
    }

    function place(): void {
        frame = undefined;
        placed.value = left.value.map((reply) => ({ ...reply, place: placeOf(reply) }));
        waitUntilSeen();
    }

    function placeSoon(): void {
        frame ??= window.requestAnimationFrame(place);
    }

    function shownIds(): string[] {
        if (document.visibilityState !== "visible") return [];

        return placed.value.filter((reply) => reply.place === "shown").map(({ id }) => id);
    }

    /** Remembers since when each reply on the screen stands there; one that slides on begins anew. */
    function noteStanding(): void {
        const ids = shownIds();
        const distanceLimit = (list.value?.getBoundingClientRect().height ?? 0) * STANDING_DISTANCE;

        for (const id of [...standing.keys()].filter((id) => !ids.includes(id))) standing.delete(id);

        for (const id of ids) {
            const top = document.getElementById(`message-${id}`)?.getBoundingClientRect().top ?? 0;
            const before = standing.get(id);

            if (before === undefined || Math.abs(top - before.top) > distanceLimit) {
                standing.set(id, { since: Date.now(), top });
            }
        }
    }

    function waitUntilSeen(): void {
        noteStanding();
        window.clearTimeout(timer);

        if (standing.size === 0) return;

        const first = Math.min(...[...standing.values()].map(({ since }) => since));

        timer = window.setTimeout(tellSeen, Math.max(0, first + SEEN_AFTER - Date.now()));
    }

    function tellSeen(): void {
        noteStanding();

        const seenSince = Date.now() - SEEN_AFTER;
        const ids = [...standing].filter(([, { since }]) => since <= seenSince).map(([id]) => id);

        if (ids.length === 0) return waitUntilSeen();

        lastSeenIds.value = new Set(ids);
        read(ids);
    }

    function read(ids: string[]): void {
        seenIds.value = new Set([...seenIds.value, ...ids]);
        reading.messages = ids;
        // Told once: a reply whose request failed is still unread for the journal, so the next visit shows it again.
        reading.post(readMessages(chatKey()).url).catch(() => undefined);
    }

    function readAll(): void {
        if (left.value.length > 0) read(left.value.map(({ id }) => id));
    }

    function noteArrivals(
        [key, ids]: readonly [string, readonly string[]],
        [keyBefore, idsBefore]: readonly [string, readonly string[]],
    ): void {
        if (key !== keyBefore) {
            arrivedIds.value = new Set();
            lastSeenIds.value = new Set();

            return;
        }

        const arrived = ids.filter((id) => !idsBefore.includes(id) && id > (idsBefore.at(-1) ?? ""));

        if (arrived.length > 0) arrivedIds.value = new Set([...arrivedIds.value, ...arrived]);
    }

    // The viewer may read a reply elsewhere, such as in another tab of the browser.
    useViewerEvent<DeliveryShown>(DELIVERY_SHOWN, ({ messageId, isReadByViewer }) => {
        if (isReadByViewer) seenIds.value = new Set([...seenIds.value, messageId]);
    });
    useViewerEvent<MessageShown>(MESSAGE_SHOWN, ({ inboxId, missedReply }) => {
        if (inboxId !== chatKey() || !missedReply) return;

        arrived.value = [...arrived.value.filter(({ id }) => id !== missedReply.id), missedReply];
    });
    onMounted(() => document.addEventListener("visibilitychange", waitUntilSeen));
    watch(() => [chatKey(), known.value.map(({ id }) => id)] as const, noteArrivals);
    watch([entries, left], place, { immediate: true, flush: "post" });
    watch(
        list,
        (element, _, onCleanup) => {
            element?.addEventListener("scroll", placeSoon, { passive: true });
            onCleanup(() => element?.removeEventListener("scroll", placeSoon));
            place();
        },
        { immediate: true, flush: "post" },
    );

    onBeforeUnmount(() => {
        document.removeEventListener("visibilitychange", waitUntilSeen);
        window.clearTimeout(timer);

        if (frame !== undefined) window.cancelAnimationFrame(frame);
    });

    return { missed, hasArrived, newIds, readAll };
}
