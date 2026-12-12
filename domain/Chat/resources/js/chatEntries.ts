import type { ChatEntryData, ChatEntryListData } from "@generated/types/chat";

/** A page of entries as the server gives it, which may hold only the ones that are new. */
export type ChatEntryPage = Pick<ChatEntryListData, "previousPosition" | "isAtEnd"> & {
    items: readonly ChatEntryData[];
};

/**
 * The entries with a page of them read anew: what the page holds takes the place of what stood there, and what stood there
 * and is not in the page any more is gone. Null when entries are missing between the two.
 */
export function joinEntries(entries: readonly ChatEntryData[], page: ChatEntryPage): ChatEntryData[] | null {
    const last = entries.at(-1);

    const hasGap = last !== undefined && (page.previousPosition ?? "") > last.position;

    if (hasGap) return null;

    const readIds = new Set(page.items.map((entry) => entry.id));
    const kept = entries.filter((entry) => !readIds.has(entry.id) && !isCovered(entry, page));

    return [...kept, ...page.items].sort((one, other) => (one.position < other.position ? -1 : 1));
}

/** Whether the entry stands where the page was read. */
function isCovered(entry: ChatEntryData, page: ChatEntryPage): boolean {
    const isAfterStart = page.previousPosition === null || entry.position > page.previousPosition;
    const last = page.items.at(-1);
    const isBeforeEnd = page.isAtEnd || (last !== undefined && entry.position <= last.position);

    return isAfterStart && isBeforeEnd;
}
