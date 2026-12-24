import type {
    ChatCardEntryData,
    ChatEntryChangesData,
    ChatEntryListData,
    ChatMessageEntryData,
} from "@generated/types/chat";

/** One entry of a chat, of any type; its type says what else it holds. */
export type ChatEntry = ChatEntryListData["items"][number];

export function isMessage(entry: ChatEntry): entry is ChatMessageEntryData {
    return entry.type === "message";
}

export function isViewerMessage(entry: ChatEntry): entry is ChatMessageEntryData {
    return isMessage(entry) && entry.isByViewer;
}

export function isOthersMessage(entry: ChatEntry): entry is ChatMessageEntryData {
    return isMessage(entry) && !entry.isByViewer;
}

export function isCard(entry: ChatEntry): entry is ChatCardEntryData {
    return entry.type === "card";
}

/** Whether the entry is a card that stands in the chat itself, as one bar. */
export function standsInChat(entry: ChatEntry): entry is ChatCardEntryData {
    return isCard(entry) && entry.card.standsInChat === true;
}

/** A page of entries as the server gives it, which may hold only the ones that are new. */
export type ChatEntryPage = Pick<ChatEntryListData, "previousPosition" | "isAtEnd"> & {
    items: readonly ChatEntry[];
};

/**
 * The entries with a page of them read anew: what the page holds takes the place of what stood there, and what stood there
 * and is not in the page any more is gone. Null when entries are missing between the two.
 */
export function joinEntries(entries: readonly ChatEntry[], page: ChatEntryPage): ChatEntry[] | null {
    const last = entries.at(-1);

    const hasGap = last !== undefined && (page.previousPosition ?? "") > last.position;

    if (hasGap) return null;

    const readIds = new Set(page.items.map((entry) => entry.id));
    const kept = entries.filter((entry) => !readIds.has(entry.id) && !isCovered(entry, page));

    return [...kept, ...page.items].sort((one, other) => (one.position < other.position ? -1 : 1));
}

/**
 * The entries with what changed among the newest ones: a changed entry takes the place of what stood there, a new one
 * comes at its place, and one shown after the previous position that is not kept any more is gone. Null when entries
 * are missing between the two.
 */
export function joinChanges(entries: readonly ChatEntry[], changes: ChatEntryChangesData): ChatEntry[] | null {
    const last = entries.at(-1);

    const hasGap = last !== undefined && (changes.previousPosition ?? "") > last.position;

    if (hasGap) return null;

    const changedIds = new Set(changes.items.map((entry) => entry.id));
    const keptIds = new Set(changes.keptIds);
    const kept = entries.filter(
        (entry) => !changedIds.has(entry.id) && (keptIds.has(entry.id) || !isAfter(entry, changes.previousPosition)),
    );

    return [...kept, ...changes.items].sort((one, other) => (one.position < other.position ? -1 : 1));
}

/** Whether an entry of the newest page is not among the entries: it was committed too late for the read that passed it. */
export function lacksEntries(entries: readonly ChatEntry[], changes: ChatEntryChangesData): boolean {
    const shownIds = new Set(entries.map((entry) => entry.id));

    return changes.keptIds.some((id) => !shownIds.has(id));
}

/** The entries with the step at its place, in the place of how it looked before. */
export function joinStep(entries: readonly ChatEntry[], step: ChatEntry): ChatEntry[] {
    const others = entries.filter((entry) => entry.id !== step.id);

    return [...others, step].sort((one, other) => (one.position < other.position ? -1 : 1));
}

/** The entries with the steps among the newest ones at their places, which a read on its way did not know yet. */
export function joinSteps(
    entries: readonly ChatEntry[],
    steps: readonly ChatEntry[],
    previousPosition: string | null,
): ChatEntry[] {
    return steps.filter((step) => isAfter(step, previousPosition)).reduce(joinStep, [...entries]);
}

/** Whether the entry stands after the position; every entry does after none, the start of the chat. */
function isAfter(entry: ChatEntry, position: string | null): boolean {
    return position === null || entry.position > position;
}

/** Whether the entry stands where the page was read. */
function isCovered(entry: ChatEntry, page: ChatEntryPage): boolean {
    const isAfterStart = page.previousPosition === null || entry.position > page.previousPosition;
    const last = page.items.at(-1);
    const isBeforeEnd = page.isAtEnd || (last !== undefined && entry.position <= last.position);

    return isAfterStart && isBeforeEnd;
}
