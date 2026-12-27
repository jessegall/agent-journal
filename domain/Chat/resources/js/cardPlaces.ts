import type { ChatCardEntryData, RecordCardData } from "@generated/types/chat";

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

/** The card of the entry as it is now: once it ended its entry has it, and until then the dock does. */
export function cardOf(entry: ChatCardEntryData, cards: ReadonlyMap<string, RecordCardData>): RecordCardData {
    const given = entry.card;
    const newest = cards.get(entry.id);

    if (newest === undefined || given.status === "ended") return given;

    return { ...newest, contextMenu: given.contextMenu };
}

/** Whether the record ended without failing. */
export function isDone(card: RecordCardData): boolean {
    return card.status === "ended" && card.iconStatus !== "failed";
}
