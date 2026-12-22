import type { ChatReplyData } from "@generated/types/chat";
import { PRIVATE } from "@shared/privateStorage";

const KEY = `${PRIVATE}chat-outbox:`;

/** A message on its way: its key has the journal take it once, however often it is sent. */
export interface UnsentMessage {
    key: string;
    chat: string;
    body: string;
    replyTo: ChatReplyData | null;
    revision?: number;
}

/** A key no other message has; also on a page without https, where the browser makes no UUID. */
export function newMessageKey(): string {
    return `${Date.now().toString(36)}-${Math.random().toString(36).slice(2)}`;
}

/** The messages of the chat this browser did not hear back about, the first written first. */
export function unsentMessages(chat: string): UnsentMessage[] {
    try {
        return JSON.parse(window.localStorage.getItem(KEY + chat) ?? "[]") as UnsentMessage[];
    } catch {
        return [];
    }
}

/** Keeps the message until it is sent, so a reload in between does not lose it. */
export function keepUnsent({ key, chat, body, replyTo, revision }: UnsentMessage): void {
    const kept = unsentMessages(chat);
    const message = { key, chat, body, replyTo, revision };
    const place = kept.findIndex((unsent) => unsent.key === key);

    // A changed message keeps its place, so the ones written after it are still sent after it.
    write(chat, place === -1 ? [...kept, message] : kept.map((unsent, index) => (index === place ? message : unsent)));
}

export function forgetUnsent({ key, chat }: Pick<UnsentMessage, "key" | "chat">): void {
    write(
        chat,
        unsentMessages(chat).filter((kept) => kept.key !== key),
    );
}

function write(chat: string, messages: UnsentMessage[]): void {
    try {
        if (messages.length === 0) window.localStorage.removeItem(KEY + chat);
        else window.localStorage.setItem(KEY + chat, JSON.stringify(messages));
    } catch {
        // A browser that keeps nothing still sends the message now.
    }
}
