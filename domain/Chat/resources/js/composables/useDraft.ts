import { watch, type Ref } from "vue";
import { PRIVATE } from "@shared/privateStorage";

const KEY = `${PRIVATE}chat-draft:`;

/**
 * Keeps what is written but not sent in each chat in this browser: it stands in the box again after a reload, and once
 * the reader comes back from another chat. A file is not kept.
 */
export function useDraft(chatKey: () => string, body: Ref<string>): void {
    body.value ||= read(chatKey());

    // The words of the chat left behind are kept before those of the next one take their place.
    watch(
        [chatKey, body],
        ([key, words], [previousKey]) => {
            if (key !== previousKey) body.value = read(key);
            else write(key, words);
        },
        { flush: "sync" },
    );
}

/** Puts words in the box of a chat that is not open yet, under what was written there already. */
export function offerDraft(chatKey: string, words: string): void {
    write(chatKey, [read(chatKey), words].filter(Boolean).join("\n\n"));
}

function read(chatKey: string): string {
    try {
        return window.localStorage.getItem(KEY + chatKey) ?? "";
    } catch {
        return "";
    }
}

function write(chatKey: string, words: string): void {
    try {
        if (words === "") window.localStorage.removeItem(KEY + chatKey);
        else window.localStorage.setItem(KEY + chatKey, words);
    } catch {
        // A browser that keeps nothing still sends messages.
    }
}
