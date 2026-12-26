import type { ChatSearchData, ChatSearchHitData } from "@generated/types/chat";

/** One place a search found, as its line shows it: a message by its writer, any other record by its name. */
export interface FoundPlace {
    title: string;
    /** The chat of a message, when the search found more than one record. */
    chat: string | null;
    at: string | null;
    line: string | null;
    href: string | null;
}

/** Every place the search found that it lists, the messages of a chat after each other. */
export function placesIn(search: ChatSearchData): FoundPlace[] {
    const isAlone = search.hits.length === 1;

    return search.hits.flatMap((hit) => (hit.messages.length > 0 ? messagesOf(hit, isAlone) : [recordOf(hit)]));
}

function messagesOf(hit: ChatSearchHitData, isAlone: boolean): FoundPlace[] {
    const chat = isAlone ? null : hit.title;

    return hit.messages.map(({ writer, at, line, href }) => ({ title: writer, chat, at, line, href }));
}

function recordOf({ title, line, href }: ChatSearchHitData): FoundPlace {
    return { title, chat: null, at: null, line, href };
}
