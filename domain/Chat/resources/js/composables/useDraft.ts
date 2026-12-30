import { computed, onScopeDispose, shallowReactive, watch, type ComputedRef, type Ref } from "vue";
import { forgetFilesBefore, keepFiles, readFiles } from "@shared/fileStorage";
import type { ChatReplyData } from "@generated/types/chat";
import { filesKey, KEPT_MILLISECONDS, readDraft, writeDraft, type OpenEdit } from "../keptDrafts";
import { unsentMessages } from "../outbox";

/** The change that was open when the reader left its chat, with the draft it stood in for. */
export type ParkedEdit = OpenEdit & { draft: string };

/** What stands in the message box, and the change of a message that can take its place there. */
type Box = {
    body: Ref<string>;
    files: Ref<File[]>;
    replyingTo: Ref<ChatReplyData | null>;
    isEditing: Ref<boolean>;
    openEdit: () => ParkedEdit | null;
    parkEdit: () => void;
    resumeEdit: (edit: ParkedEdit) => void;
    addToKeptDraft: (words: string) => void;
};

/** The open box of each chat, which takes offered words itself: it would write its own over what is only stored. */
const openBoxes = new Map<string, (words: string) => void>();

/**
 * Keeps what is written but not sent in each chat apart, so the box is as it was after a reload, and once the reader
 * comes back from another chat: its words, the message it answers, its files and an open change of a message. It says
 * whether the browser refused to keep files, which a reload would then lose.
 */
export function useDraft(chatKey: () => string, box: Box): { losesFiles: ComputedRef<boolean> } {
    const { body, files, replyingTo, isEditing, openEdit, parkEdit, resumeEdit, addToKeptDraft } = box;
    const heldFiles = shallowReactive(new Map<string, File[]>());
    const refusedChats = shallowReactive(new Set<string>());
    let isChanging = false;

    const losesFiles = computed(() => [...refusedChats].some((chat) => heldFiles.has(chat)));

    void forgetFilesBefore(Date.now() - KEPT_MILLISECONDS);
    fillBox(chatKey());
    openBoxes.set(chatKey(), takeWords);

    onScopeDispose(() => leaveBox(chatKey()));

    // What stands in the chat left behind is kept already, as every change is, before that of the next one shows.
    watch(
        [chatKey, body, replyingTo, isEditing],
        ([key], [previousKey]) => {
            if (isChanging) return;
            if (key !== previousKey) changeChat(previousKey, key);
            else keep(key);
        },
        { flush: "sync" },
    );

    watch(
        files,
        (given) => {
            if (!isChanging) void hold(chatKey(), given);
        },
        { flush: "sync" },
    );

    function changeChat(left: string, opened: string): void {
        leaveBox(left);
        openBoxes.set(opened, takeWords);

        // A change of a message that is not sent yet ends here, as that message goes on its way without it.
        if (openEdit()?.key) writeDraft(left, { ...readDraft(left), edit: null });

        isChanging = true;
        parkEdit();
        files.value = [];
        replyingTo.value = null;
        body.value = "";
        isChanging = false;

        fillBox(opened);
    }

    /** Puts back what is kept of the chat; files come a moment later when this page did not hold them yet. */
    function fillBox(chat: string): void {
        const { words, replyingTo: answered, edit } = readDraft(chat);
        const held = heldFiles.get(chat);
        const isGone = edit !== null && edit.entry === null && !isUnsent(chat, edit.key);

        isChanging = true;
        body.value ||= isGone ? under(words, edit.words) : words;
        replyingTo.value ??= answered;
        if (held) files.value = held;
        if (edit && !isGone) resumeEdit({ ...edit, draft: words });
        isChanging = false;

        if (!held) void fillFiles(chat);
    }

    async function fillFiles(chat: string): Promise<void> {
        const kept = await readFiles(filesKey(chat));

        const isStillOpen = chatKey() === chat && !heldFiles.has(chat);

        if (kept.length > 0 && isStillOpen) files.value = [...kept, ...files.value];
    }

    function keep(chat: string): void {
        const edit = openEdit();

        writeDraft(chat, { words: edit?.draft ?? body.value, replyingTo: replyingTo.value, edit: withoutDraft(edit) });
    }

    async function hold(chat: string, given: File[]): Promise<void> {
        if (given.length > 0) heldFiles.set(chat, given);
        else heldFiles.delete(chat);

        if (await keepFiles(filesKey(chat), given)) refusedChats.delete(chat);
        else refusedChats.add(chat);
    }

    /** Puts offered words under what stands in the box, or under the draft a change of a message stands in for. */
    function takeWords(words: string): void {
        if (isEditing.value) {
            addToKeptDraft(words);
            keep(chatKey());
        } else {
            body.value = under(body.value, words);
        }
    }

    function leaveBox(key: string): void {
        if (openBoxes.get(key) === takeWords) openBoxes.delete(key);
    }

    return { losesFiles };
}

/** Puts words in the box of a chat, open or not, under what was written there already. */
export function offerDraft(chatKey: string, words: string): void {
    const take = openBoxes.get(chatKey);
    const kept = readDraft(chatKey);

    if (take) take(words);
    else writeDraft(chatKey, { ...kept, words: under(kept.words, words) });
}

/** The words under those that stand there. */
export function under(standing: string, words: string): string {
    return [standing, words].filter(Boolean).join("\n\n");
}

function isUnsent(chat: string, key: string | null): boolean {
    return unsentMessages(chat).some((message) => message.key === key);
}

function withoutDraft(edit: ParkedEdit | null): OpenEdit | null {
    return edit && { key: edit.key, entry: edit.entry, words: edit.words };
}
