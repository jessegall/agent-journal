import type {
    BulkReceiverData,
    ChatCardEntryData,
    ChatEntryChangesData,
    ChatEntryListData,
    ChatMessageEntryData,
} from "@generated/types/chat";
import type { TextBlockData } from "@generated/types/core";
import type { WrittenReply } from "./composables/useAgentText";

/** A text the agent is still writing, which stands among the entries where its message will. */
export interface WritingEntry {
    type: "writing";
    id: string;
    position: string;
    at: string;
    actorId: string;
    isByViewer: false;
    blocks: TextBlockData[];
}

/** One entry of a chat as the server gives it, of any type; its type says what else it holds. */
export type SavedEntry = ChatEntryListData["items"][number];

/** One entry a chat shows: one of the server, or a text that is still being written. */
export type ChatEntry = SavedEntry | WritingEntry;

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
    items: readonly SavedEntry[];
};

/**
 * The entries with a page of them read anew: what the page holds takes the place of what stood there, and what stood
 * there and is not in the page any more is gone. Null when entries are missing between the page and the position up to
 * which the entries are whole.
 */
export function joinEntries(
    entries: readonly SavedEntry[],
    page: ChatEntryPage,
    wholeUntil: string | undefined = entries.at(-1)?.position,
): SavedEntry[] | null {
    if (hasGap(wholeUntil, page.previousPosition)) return null;

    const readIds = new Set(page.items.map((entry) => entry.id));
    const kept = entries.filter((entry) => !readIds.has(entry.id) && !isCovered(entry, page));

    return [...kept, ...page.items].sort((one, other) => (one.position < other.position ? -1 : 1));
}

/**
 * The entries with what changed among the newest ones: a changed entry takes the place of what stood there, a new one
 * comes at its place, and one shown after the previous position that is not kept any more is gone. Null when entries
 * are missing between the changes and the position up to which the entries are whole.
 */
export function joinChanges(
    entries: readonly SavedEntry[],
    changes: ChatEntryChangesData,
    wholeUntil: string | undefined = entries.at(-1)?.position,
): SavedEntry[] | null {
    if (hasGap(wholeUntil, changes.previousPosition)) return null;

    const changedIds = new Set(changes.items.map((entry) => entry.id));
    const keptIds = new Set(changes.keptIds);
    const kept = entries.filter(
        (entry) => !changedIds.has(entry.id) && (keptIds.has(entry.id) || !isAfter(entry, changes.previousPosition)),
    );

    return [...kept, ...changes.items].sort((one, other) => (one.position < other.position ? -1 : 1));
}

/** The ids of the newest page that are not among the entries: committed too late for the read that passed them. */
export function lackedIds(entries: readonly SavedEntry[], changes: ChatEntryChangesData): string[] {
    const shownIds = new Set(entries.map((entry) => entry.id));

    return changes.keptIds.filter((id) => !shownIds.has(id));
}

/**
 * The entries with the step at its place, which never changes, in the place of how it looked before. It is looked for
 * from the end, as nearly every step is one of the newest entries.
 */
export function joinStep(entries: readonly SavedEntry[], step: SavedEntry): SavedEntry[] {
    const place = entries.findLastIndex(({ position }) => position <= step.position);

    if (entries[place]?.id === step.id) return entries.with(place, step);
    if (place === entries.length - 1) return [...entries, step];

    const others = entries.filter((entry) => entry.id !== step.id);

    return [...others, step].sort((one, other) => (one.position < other.position ? -1 : 1));
}

/** The entries with the steps among the newest ones at their places, which a read on its way did not know yet. */
export function joinSteps(
    entries: readonly SavedEntry[],
    steps: readonly SavedEntry[],
    previousPosition: string | null,
): SavedEntry[] {
    return steps.filter((step) => isAfter(step, previousPosition)).reduce(joinStep, [...entries]);
}

/** One agent that got a message to several, with what the messages to them have in common. */
export type ShownReceiver = { bulkId: string; receiver: BulkReceiverData };

/** The entries with the agent on the card of the message: in the place of its line before, or under the others. */
export function joinReceiver(entries: readonly SavedEntry[], { bulkId, receiver }: ShownReceiver): SavedEntry[] {
    return entries.map((entry) =>
        entry.type === "bulk-message" && entry.bulkId === bulkId
            ? { ...entry, receivers: withReceiver(entry.receivers, receiver) }
            : entry,
    );
}

function withReceiver(receivers: readonly BulkReceiverData[], receiver: BulkReceiverData): BulkReceiverData[] {
    const place = receivers.findIndex(({ messageId }) => messageId === receiver.messageId);

    return place === -1 ? [...receivers, receiver] : receivers.with(place, receiver);
}

/**
 * The entries with each text the agent is still writing at its place among them, so it stands the same as its message
 * will; a text without anything after it is left out.
 */
export function joinWriting(entries: readonly SavedEntry[], replies: readonly WrittenReply[]): readonly ChatEntry[] {
    const writing = replies
        .filter(({ position }) => hasEntryAfter(entries, position))
        .map(
            ({ position, actorId, blocks }): WritingEntry => ({
                type: "writing",
                id: `writing-${position}`,
                position,
                at: position,
                actorId,
                isByViewer: false,
                blocks,
            }),
        );

    return writing.reduce(withEntry, entries);
}

function withEntry(entries: readonly ChatEntry[], added: ChatEntry): readonly ChatEntry[] {
    const place = entries.findLastIndex(({ position }) => position <= added.position);

    return entries.toSpliced(place + 1, 0, added);
}

/** Whether something came into the chat after the position; the entries stand in their order. */
export function hasEntryAfter(entries: readonly ChatEntry[], position: string): boolean {
    const last = entries.at(-1);

    return last !== undefined && last.position > position;
}

/** Whether entries are missing between those shown and a page that begins after the position; never with none shown. */
function hasGap(wholeUntil: string | undefined, previousPosition: string | null): boolean {
    return wholeUntil !== undefined && (previousPosition ?? "") > wholeUntil;
}

/** Whether the entry stands after the position; every entry does after none, the start of the chat. */
function isAfter(entry: SavedEntry, position: string | null): boolean {
    return position === null || entry.position > position;
}

/** Whether the entry stands where the page was read. */
function isCovered(entry: SavedEntry, page: ChatEntryPage): boolean {
    const isAfterStart = page.previousPosition === null || entry.position > page.previousPosition;
    const last = page.items.at(-1);
    const isBeforeEnd = page.isAtEnd || (last !== undefined && entry.position <= last.position);

    return isAfterStart && isBeforeEnd;
}
