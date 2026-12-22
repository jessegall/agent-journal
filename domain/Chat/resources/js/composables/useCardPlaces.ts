import { computed, onBeforeUnmount, ref, shallowRef, watch, type ComputedRef, type Ref } from "vue";
import { useFloatingDockItems } from "./useFloatingDockItems";
import type { ChatDockData, ChatEntryData, DockItemData, RecordCardData } from "@generated/types/chat";

/** What the cards that stand in the chat itself show at their places, each by the id of its entry. */
export type CardPlaces = {
    /** The places that are empty, as their card is in the dock or in a window. */
    emptyIds: ReadonlySet<string>;
    /** The cards that are done and share one line with the others beside them. */
    joinedIds: ReadonlySet<string>;
    /** The cards that are open in the chat. */
    openIds: ReadonlySet<string>;
    /** The cards as the dock read them last, which is newer than their entry while the record is busy. */
    cards: ReadonlyMap<string, RecordCardData>;
};

/** How long a whole card is off the screen before it docks, in milliseconds. */
const GONE_MS = 120;

/** How long a card is on the screen before the reader has seen how it ended, in milliseconds. */
const SEEN_MS = 500;

type DockItemPlace = NonNullable<DockItemData["place"]>;

type PlacedItem = DockItemData & { place: DockItemPlace };

/**
 * Where each card that stands in the chat shows: at its place, or in the dock while that place is off the screen, never
 * at both. It docks once its whole place was gone for a moment, and is back once a whole bar of it can be seen. One that
 * ended does not dock any more, unless nobody saw yet that it failed: seen says so. Cards that are done join
 * into one line, which only happens off the screen, so nothing moves in front of the reader.
 */
export function useCardPlaces(options: {
    list: Ref<HTMLElement | null>;
    content: Ref<HTMLElement | null>;
    dock: () => ChatDockData | null | undefined;
    entries: () => readonly ChatEntryData[];
    isAtEnd: Ref<boolean>;
    seen: (item: DockItemData) => void;
    lost: (entry: ChatEntryData) => void;
}): {
    dock: ComputedRef<ChatDockData | null>;
    places: ComputedRef<CardPlaces>;
    joinedIds: Ref<ReadonlySet<string>>;
    startLooking: () => void;
    stopLooking: () => void;
    toggleCard: (entryId: string) => void;
    joinDone: (groups: readonly ChatEntryData[][]) => void;
} {
    const { isFloating } = useFloatingDockItems();
    const awayIds = shallowRef<ReadonlySet<string>>(new Set());
    const joinedIds = shallowRef<ReadonlySet<string>>(new Set());
    const openIds = shallowRef<ReadonlySet<string>>(new Set());
    const cards = shallowRef<ReadonlyMap<string, RecordCardData>>(new Map());
    const isLooking = ref(false);
    const leaving = new Map<string, number>();
    const showing = new Map<string, number>();
    const lookedAtIds = new Set<string>();
    const groupedIds = new Set<string>();
    let groups: readonly ChatEntryData[][] = [];
    const sizes = new ResizeObserver(look);

    const placedItems = computed(() => (options.dock()?.items ?? []).filter(isPlaced));

    const dock = computed(() => {
        const given = options.dock();

        return given ? { ...given, items: given.items.filter((item) => !isPlaced(item) || isAway(item)) } : null;
    });

    const emptyIds = computed(
        () =>
            new Set(
                placedItems.value
                    .filter((item) => isAway(item) || isFloating(item.key))
                    .map(({ place }) => place.entryId),
            ),
    );

    const places = computed(() => ({
        emptyIds: emptyIds.value,
        joinedIds: joinedIds.value,
        openIds: openIds.value,
        cards: cards.value,
    }));

    function isAway({ place }: PlacedItem): boolean {
        return awayIds.value.has(place.entryId);
    }

    function startLooking(): void {
        isLooking.value = true;
        look();
    }

    function stopLooking(): void {
        isLooking.value = false;
    }

    function look(): void {
        const view = options.list.value;

        if (!isLooking.value || view === null || view.clientHeight === 0) return;

        const away = new Set(placedItems.value.filter(isAway).map(({ place }) => place.entryId));

        for (const item of placedItems.value) lookAt(item, view, away);

        if (!isSame(away, awayIds.value)) awayIds.value = away;

        joinOffScreen(view);
    }

    function lookAt(item: PlacedItem, view: HTMLElement, away: Set<string>): void {
        const { entryId } = item.place;
        const place = placeIn(view, entryId);

        if (place === null) {
            if (isOutside(item.place) && mayDock(item)) away.add(entryId);

            return;
        }

        const seen = seenHeight(place, view);
        const isFirstLook = !lookedAtIds.has(entryId);

        lookedAtIds.add(entryId);

        if (seen >= barHeight(place)) {
            away.delete(entryId);
            noteShowing(item);
        } else {
            forget(showing, entryId);
        }

        if (seen > 0) return forget(leaving, entryId);
        if (away.has(entryId) || !mayDock(item)) return;

        if (isFirstLook) away.add(entryId);
        else after(leaving, entryId, GONE_MS, () => dockIfGone(entryId));
    }

    function dockIfGone(entryId: string): void {
        const view = options.list.value;
        const item = placedItems.value.find(({ place }) => place.entryId === entryId);
        const place = view && placeIn(view, entryId);

        if (!item || !view || !place || !mayDock(item) || seenHeight(place, view) > 0) return;

        awayIds.value = new Set([...awayIds.value, entryId]);
    }

    function noteShowing(item: PlacedItem): void {
        const hasUnseenEnd = item.card.status === "ended" && mayDock(item) && !item.isPinned;

        if (!hasUnseenEnd || document.visibilityState !== "visible") return forget(showing, item.place.entryId);

        after(showing, item.place.entryId, SEEN_MS, () => options.seen(item));
    }

    /** Whether the place stands outside the entries the page holds, and not only on its way to it. */
    function isOutside({ position }: DockItemPlace): boolean {
        const entries = options.entries();
        const first = entries[0];
        const last = entries.at(-1);

        if (first === undefined || last === undefined) return false;

        return position < first.position || (position > last.position && !options.isAtEnd.value);
    }

    /** Joins the cards of a group that are done when the group is new to the page, as nobody saw it otherwise. */
    function joinDone(given: readonly ChatEntryData[][]): void {
        const added = given.filter((group) => !group.some(({ id }) => groupedIds.has(id)));

        groups = given;
        given.flat().forEach(({ id }) => groupedIds.add(id));
        joinGroups(added);
    }

    function joinOffScreen(view: HTMLElement): void {
        joinGroups(
            groups.filter(([first]) => {
                const group = view.querySelector<HTMLElement>(`[data-card-places="${first.id}"]`);

                return group !== null && seenHeight(group, view) <= 0;
            }),
        );
    }

    function joinGroups(joining: readonly ChatEntryData[][]): void {
        const ids = joining.map((group) => group.filter(canJoin).map(({ id }) => id));
        const joined = new Set([...joinedIds.value, ...ids.filter((done) => done.length > 1).flat()]);

        if (joined.size > joinedIds.value.size) joinedIds.value = joined;
    }

    function canJoin(entry: ChatEntryData): boolean {
        const card = cardOf(entry, cards.value);

        return isDone(card) && !emptyIds.value.has(entry.id) && !openIds.value.has(entry.id);
    }

    function toggleCard(entryId: string): void {
        const others = [...openIds.value].filter((id) => id !== entryId);

        openIds.value = new Set(openIds.value.has(entryId) ? others : [...others, entryId]);
    }

    /** Keeps each card as the dock has it; one that went without saying how it ended is read again. */
    function keepCards(items: readonly PlacedItem[], before: readonly PlacedItem[] = []): void {
        const kept = new Map(cards.value);
        const ids = new Set(items.map(({ place }) => place.entryId));

        for (const { card, place } of items) kept.set(place.entryId, card);

        for (const { card, place } of before) {
            if (ids.has(place.entryId) || card.status === "ended") continue;

            const entry = options.entries().find(({ id }) => id === place.entryId);

            kept.delete(place.entryId);

            if (entry) options.lost(entry);
        }

        cards.value = kept;
    }

    function observe(element: HTMLElement | null, before?: HTMLElement | null): void {
        before?.removeEventListener("scroll", look);
        element?.addEventListener("scroll", look, { passive: true });
        observeSizes();
    }

    function observeSizes(): void {
        const content = options.content.value?.parentElement;

        sizes.disconnect();

        if (options.list.value) sizes.observe(options.list.value);
        if (content) sizes.observe(content);
    }

    watch(options.list, observe, { immediate: true });
    watch(options.content, observeSizes);
    watch(placedItems, keepCards, { immediate: true });
    watch([placedItems, options.entries], look, { flush: "post" });
    document.addEventListener("visibilitychange", look);

    onBeforeUnmount(() => {
        document.removeEventListener("visibilitychange", look);
        options.list.value?.removeEventListener("scroll", look);
        sizes.disconnect();
        [...leaving.values(), ...showing.values()].forEach((timer) => window.clearTimeout(timer));
    });

    return { dock, places, joinedIds, startLooking, stopLooking, toggleCard, joinDone };
}

/** The card of the entry as it is now: once it ended its entry has it, and until then the dock does. */
export function cardOf(entry: ChatEntryData, cards: ReadonlyMap<string, RecordCardData>): RecordCardData {
    const given = entry.card!;
    const newest = cards.get(entry.id);

    if (newest === undefined || given.status === "ended") return given;

    return { ...newest, contextMenu: given.contextMenu };
}

/** Whether the record ended without failing. */
export function isDone(card: RecordCardData): boolean {
    return card.status === "ended" && card.iconStatus !== "failed";
}

function isPlaced(item: DockItemData): item is PlacedItem {
    return item.place !== undefined;
}

function mayDock(item: DockItemData): boolean {
    return !item.isFinished;
}

function placeIn(view: HTMLElement, entryId: string): HTMLElement | null {
    return view.querySelector<HTMLElement>(`[data-card-place="${entryId}"]`);
}

/** How much of the element can be seen in the list, in pixels; nothing or less when it is off the screen. */
function seenHeight(element: HTMLElement, view: HTMLElement): number {
    const box = element.getBoundingClientRect();
    const shown = view.getBoundingClientRect();

    return Math.min(box.bottom, shown.bottom) - Math.max(box.top, shown.top);
}

/** The height of a folded card at the place, without the frame around it. */
function barHeight(place: HTMLElement): number {
    return Number.parseFloat(getComputedStyle(place).minHeight) - 2 * place.clientTop;
}

function after(timers: Map<string, number>, id: string, milliseconds: number, act: () => void): void {
    if (timers.has(id)) return;

    const timer = window.setTimeout(() => {
        timers.delete(id);
        act();
    }, milliseconds);

    timers.set(id, timer);
}

function forget(timers: Map<string, number>, id: string): void {
    window.clearTimeout(timers.get(id));
    timers.delete(id);
}

function isSame(one: ReadonlySet<string>, other: ReadonlySet<string>): boolean {
    return one.size === other.size && [...one].every((id) => other.has(id));
}
