import { useForm } from "@inertiajs/vue3";
import { computed, nextTick, shallowRef, type Ref } from "vue";
import type { ChatMessageEntryData } from "@generated/types/chat";
import { isViewerMessage, type ChatEntry } from "../chatEntries";
import { useConversationHost } from "../conversationHost";
import { under, type ParkedEdit } from "./useDraft";
import type { useSendQueue } from "./useSendQueue";

type EditedMessage = {
    key: string | null;
    entry: ChatMessageEntryData | null;
    draft: string;
    save: (body: string) => void;
};

type MessageEditsOptions = {
    changeHref: () => string;
    entries: () => readonly ChatEntry[];
    changeMessage: (id: string, changes: Partial<ChatMessageEntryData>) => void;
    body: Ref<string>;
    focus: () => void;
    queue: Pick<ReturnType<typeof useSendQueue>, "sendingEntry" | "lastUnsent" | "changeUnsent" | "resume">;
};

/** Edits a sent or queued message and restores the draft when the edit ends. */
export function useMessageEdits({ changeHref, entries, changeMessage, body, focus, queue }: MessageEditsOptions) {
    const { sendingEntry, lastUnsent, changeUnsent, resume } = queue;
    const { isWindow, nameOf } = useConversationHost();
    const editing = shallowRef<EditedMessage | null>(null);
    const editingKey = computed(() => editing.value?.key);
    const isEditing = computed(() => editing.value !== null);

    function startEdit(entry: ChatMessageEntryData): void {
        const message = sendingEntry(entry.id);

        if (message !== undefined) return startChange(message);

        fillBox(entry.text, { key: null, entry }, (body) => saveEdit(entry, body));
    }

    function startChange({ key, body }: { key: string; body: string }): void {
        fillBox(body, { key, entry: null }, (changed) => changeUnsent(key, changed));
    }

    function fillBox(text: string, target: Pick<EditedMessage, "key" | "entry">, save: (body: string) => void): void {
        editing.value = { ...target, save, draft: editing.value?.draft ?? body.value };
        body.value = text;
        void nextTick(() => focus());
    }

    function editLast(): void {
        const unsent = lastUnsent();

        if (unsent !== undefined) return startChange(unsent);

        const last = entries().findLast(isViewerMessage);

        if (last !== undefined) startEdit(last);
    }

    function saveChange(): boolean {
        if (editing.value === null) return false;

        editing.value.save(body.value);
        endEdit();

        return true;
    }

    function endEdit(): void {
        body.value = editing.value?.draft ?? "";
        editing.value = null;

        resume();
    }

    /**
     * Ends the change of a sent message as the reader goes to another chat, and returns it with its words so that it
     * can be given back there. The draft it stood in for stays out of it. A queued message is not kept.
     */
    function parkEdit(): ParkedEdit | null {
        const current = editing.value;

        if (current === null) return null;

        const parked = current.entry ? { entry: current.entry, draft: current.draft, words: body.value } : null;

        editing.value = null;

        resume();

        return parked;
    }

    /** Gives back a change of a sent message that was parked in this chat, with its words. */
    function resumeEdit({ entry, draft, words }: ParkedEdit): void {
        editing.value = { key: null, entry, draft, save: (changed) => saveEdit(entry, changed) };
        body.value = words;

        void nextTick(() => focus());
    }

    /** Puts words under the draft that comes back once the edit ends. */
    function addToKeptDraft(words: string): void {
        if (editing.value === null) return;

        editing.value = { ...editing.value, draft: under(editing.value.draft, words) };
    }

    function saveEdit(entry: ChatMessageEntryData, body: string): void {
        const restore = (): void => changeMessage(entry.id, { text: entry.text, isEdited: entry.isEdited });

        changeMessage(entry.id, { text: body, isEdited: true });
        useForm({ message: entry.id, body }).post(changeHref(), {
            only: isWindow ? [nameOf("newestEntries")] : [],
            async: true,
            preserveScroll: true,
            preserveState: true,
            onError: restore,
            onHttpException: restore,
            onNetworkError: restore,
        });
    }

    return { editingKey, isEditing, startEdit, editLast, saveChange, endEdit, parkEdit, resumeEdit, addToKeptDraft };
}
