import { computed, onScopeDispose, shallowReactive, watch, type ComputedRef, type Ref } from "vue";
import { forgetStored, keepStored, readStored } from "@shared/browserStorage";
import { PRIVATE } from "@shared/privateStorage";
import type { ChatMessageEntryData, ChatReplyData } from "@generated/types/chat";

const KEY = `${PRIVATE}chat-draft:`;

/** The change of a sent message that was open when the reader left its chat, with the draft it stood in for. */
export type ParkedEdit = {
    entry: ChatMessageEntryData;
    draft: string;
    words: string;
};

/** What stands in the message box, and the change of a sent message that can take its place there. */
type Box = {
    body: Ref<string>;
    files: Ref<File[]>;
    replyingTo: Ref<ChatReplyData | null>;
    isEditing: Ref<boolean>;
    parkEdit: () => ParkedEdit | null;
    resumeEdit: (edit: ParkedEdit) => void;
    addToKeptDraft: (words: string) => void;
};

/** The open box of each chat, which takes offered words itself: it would write its own over what is only stored. */
const openBoxes = new Map<string, (words: string) => void>();

/**
 * Keeps what is written but not sent in each chat apart. The words stand in the box again after a reload, and once the
 * reader comes back from another chat. A file, the message that is answered and a change of a sent message are kept
 * only while the page is open, so it says whether another chat holds any.
 */
export function useDraft(
    chatKey: () => string,
    { body, files, replyingTo, isEditing, parkEdit, resumeEdit, addToKeptDraft }: Box,
): { holdsElsewhere: ComputedRef<boolean> } {
    const besideWords = shallowReactive(
        new Map<string, { files: File[]; replyingTo: ChatReplyData | null; edit: ParkedEdit | null }>(),
    );
    const holdsElsewhere = computed(() => besideWords.size > 0);

    body.value ||= read(chatKey());
    openBoxes.set(chatKey(), takeWords);

    onScopeDispose(() => leaveBox(chatKey()));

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
        const edit = parkEdit();

        leaveBox(left);
        openBoxes.set(opened, takeWords);

        const kept = besideWords.get(opened);

        besideWords.delete(opened);

        if (files.value.length > 0 || replyingTo.value !== null || edit !== null) {
            besideWords.set(left, { files: files.value, replyingTo: replyingTo.value, edit });
        }

        files.value = kept?.files ?? [];
        replyingTo.value = kept?.replyingTo ?? null;
        body.value = read(opened);

        if (kept?.edit) resumeEdit(kept.edit);
    }

    /** Puts offered words under what stands in the box, or under the draft a change of a sent message stands in for. */
    function takeWords(words: string): void {
        if (isEditing.value) addToKeptDraft(words);
        else body.value = under(body.value, words);
    }

    function leaveBox(key: string): void {
        if (openBoxes.get(key) === takeWords) openBoxes.delete(key);
    }

    return { holdsElsewhere };
}

/** Puts words in the box of a chat, open or not, under what was written there already. */
export function offerDraft(chatKey: string, words: string): void {
    const take = openBoxes.get(chatKey);

    if (take) take(words);
    else write(chatKey, under(read(chatKey), words));
}

/** The words under those that stand there. */
export function under(standing: string, words: string): string {
    return [standing, words].filter(Boolean).join("\n\n");
}

function read(chatKey: string): string {
    return readStored("local", KEY + chatKey) ?? "";
}

function write(chatKey: string, words: string): void {
    if (words === "") forgetStored("local", KEY + chatKey);
    else keepStored("local", KEY + chatKey, words);
}
