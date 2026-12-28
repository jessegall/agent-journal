import type { ChatReplyData } from "@generated/types/chat";
import { forgetStored, keepStoredJson, readStoredJson } from "@shared/browserStorage";
import { PRIVATE } from "@shared/privateStorage";

const KEY = `${PRIVATE}chat-outbox:`;

/** A message on its way: its key has the journal take it once, however often it is sent. */
export interface UnsentMessage {
    key: string;
    chat: string;
    body: string;
    replyTo: ChatReplyData | null;
    revision?: number;
    /** Whether files went with it, which no reload keeps. */
    hadFiles?: boolean;
}

/** A key no other message has; also on a page without https, where the browser makes no UUID. */
export function newMessageKey(): string {
    return `${Date.now().toString(36)}-${Math.random().toString(36).slice(2)}`;
}

/** The messages of the chat this browser did not hear back about, the first written first. */
export function unsentMessages(chat: string): UnsentMessage[] {
    return readStoredJson("local", KEY + chat, listIn) ?? [];
}

/** Keeps the message until it is sent, so a reload in between does not lose it. */
export function keepUnsent({ key, chat, body, replyTo, revision, hadFiles }: UnsentMessage): void {
    const kept = unsentMessages(chat);
    const message = { key, chat, body, replyTo, revision, hadFiles };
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
    if (messages.length === 0) forgetStored("local", KEY + chat);
    else keepStoredJson("local", KEY + chat, messages);
}

/** The messages in what was stored, or null when it holds something else. */
function listIn(decoded: unknown): UnsentMessage[] | null {
    return Array.isArray(decoded) ? decoded : null;
}
