import { useHttp } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, onMounted, ref, shallowRef, watch, type Ref } from "vue";
import type { MissedReplyData } from "@generated/types/chat";
import { read as readMessages } from "@generated/routes/chats";
import type { ChatEntry } from "../chatEntries";

/** For how long a reply stands on the screen before it counts as seen, in milliseconds. */
const SEEN_AFTER = 600;

/** How far a reply has to reach into the list before it counts as on the screen, in pixels. */
const EDGE = 48;

interface MissedReplyOptions {
    chatKey: () => string;
    entries: () => readonly ChatEntry[];
    missedReplies: () => readonly MissedReplyData[];
    list: Ref<HTMLElement | null>;
}

/** Where a reply stands for the reader: above what the list shows, below it, or in it. */
export type ReplyPlace = "above" | "below" | "shown";

export type PlacedReply = MissedReplyData & { place: ReplyPlace };

/**
 * The replies the reader missed: where each stands, and which were on the screen. One that stood in the list for a
 * moment while the page was visible is read, and those are told together.
 */
export function useMissedReplies({ chatKey, entries, missedReplies, list }: MissedReplyOptions) {
    const reading = useHttp<{ messages: string[] }>({ messages: [] });
    const seenIds = ref<ReadonlySet<string>>(new Set());
    const lastSeenIds = ref<ReadonlySet<string>>(new Set());
    const arrivedIds = ref<ReadonlySet<string>>(new Set());
    const placed = shallowRef<readonly PlacedReply[]>([]);
    let timer: number | undefined;
    let frame: number | undefined;

    const left = computed(() => missedReplies().filter(({ id }) => !seenIds.value.has(id)));
    const missed = computed(() => placed.value.filter(({ place }) => place !== "shown"));
    const hasArrived = computed(() =>
        missed.value.some(({ id, place }) => place === "below" && arrivedIds.value.has(id)),
    );
    const newIds = computed<ReadonlySet<string>>(
        () => new Set([...left.value.map(({ id }) => id), ...lastSeenIds.value]),
    );

    function placeOf(id: string): ReplyPlace {
        const reply = document.getElementById(`message-${id}`);
        const box = list.value?.getBoundingClientRect();

        if (reply === null || box === undefined) return id < (entries()[0]?.id ?? "") ? "above" : "below";

        const { top, bottom } = reply.getBoundingClientRect();

        if (bottom <= box.top + EDGE) return "above";

        return top >= box.bottom - EDGE ? "below" : "shown";
    }

    function place(): void {
        frame = undefined;
        placed.value = left.value.map((reply) => ({ ...reply, place: placeOf(reply.id) }));
        waitUntilSeen();
    }

    function placeSoon(): void {
        frame ??= window.requestAnimationFrame(place);
    }

    function shownIds(): string[] {
        return placed.value.filter((reply) => reply.place === "shown").map(({ id }) => id);
    }

    function waitUntilSeen(): void {
        const isAnyShown = shownIds().length > 0 && document.visibilityState === "visible";

        if (!isAnyShown) {
            window.clearTimeout(timer);
            timer = undefined;

            return;
        }

        timer ??= window.setTimeout(tellSeen, SEEN_AFTER);
    }

    function tellSeen(): void {
        timer = undefined;
        place();

        const ids = shownIds();

        if (ids.length === 0) return;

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

    onMounted(() => document.addEventListener("visibilitychange", waitUntilSeen));
    watch(() => [chatKey(), missedReplies().map(({ id }) => id)] as const, noteArrivals);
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
