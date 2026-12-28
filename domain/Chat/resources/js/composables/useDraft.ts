import { watch, type Ref } from "vue";
import { forgetStored, keepStored, readStored } from "@shared/browserStorage";
import { PRIVATE } from "@shared/privateStorage";
import type { ChatReplyData } from "@generated/types/chat";

const KEY = `${PRIVATE}chat-draft:`;

/** What stands in the message box, and the change of a sent message that can take its place there. */
type Box = {
    body: Ref<string>;
    files: Ref<File[]>;
    replyingTo: Ref<ChatReplyData | null>;
    isEditing: Ref<boolean>;
    dropEdit: () => void;
};

/**
 * Keeps what is written but not sent in each chat apart. The words stand in the box again after a reload, and once the
 * reader comes back from another chat. A file and the message that is answered are kept only while the page is open.
 */
export function useDraft(chatKey: () => string, { body, files, replyingTo, isEditing, dropEdit }: Box): void {
    const besideWords = new Map<string, { files: File[]; replyingTo: ChatReplyData | null }>();

    body.value ||= read(chatKey());

    // The words of the chat left behind are kept before those of the next one take their place.
    watch(
        [chatKey, body],
        ([key, words], [previousKey]) => {
            if (key !== previousKey) changeChat(previousKey, key);
            else if (!isEditing.value) write(key, words);
        },
        { flush: "sync" },
    );

    function changeChat(left: string, opened: string): void {
        dropEdit();
        besideWords.set(left, { files: files.value, replyingTo: replyingTo.value });

        const kept = besideWords.get(opened);

        files.value = kept?.files ?? [];
        replyingTo.value = kept?.replyingTo ?? null;
        body.value = read(opened);
    }
}

/** Puts words in the box of a chat that is not open yet, under what was written there already. */
export function offerDraft(chatKey: string, words: string): void {
    write(chatKey, [read(chatKey), words].filter(Boolean).join("\n\n"));
}

function read(chatKey: string): string {
    return readStored("local", KEY + chatKey) ?? "";
}

function write(chatKey: string, words: string): void {
    if (words === "") forgetStored("local", KEY + chatKey);
    else keepStored("local", KEY + chatKey, words);
}
