import { useForm } from "@inertiajs/vue3";
import { computed, nextTick, shallowRef, type Ref } from "vue";
import { showToast } from "@shared/toasts";
import { translate } from "@shared/translate";
import type { ChatMessageEntryData } from "@generated/types/chat";
import { isViewerMessage, type ChatEntry } from "../chatEntries";
import { useConversationHost } from "../conversationHost";
import { under, type ParkedEdit } from "./useDraft";
import type { useSendQueue } from "./useSendQueue";

type EditedMessage = {
    key: string | null;
    entry: ParkedEdit["entry"];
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

    /** The change that is open now, with its words and the draft it stands in for. */
    function openEdit(): ParkedEdit | null {
        if (editing.value === null) return null;

        const { key, entry, draft } = editing.value;

        return { key, entry: entry && partOf(entry), draft, words: body.value };
    }

    /** Ends the change as the reader goes to another chat, where it waits with its words until they come back. */
    function parkEdit(): void {
        if (editing.value === null) return;

        editing.value = null;

        resume();
    }

    /** Opens the change again that waited in this chat, with its words. */
    function resumeEdit({ key, entry, draft, words }: ParkedEdit): void {
        if (entry) editing.value = { key: null, entry, draft, save: (changed) => saveEdit(entry, changed) };
        else if (key) editing.value = { key, entry, draft, save: (changed) => changeUnsent(key, changed) };

        body.value = words;

        void nextTick(() => focus());
    }

    /** Puts words under the draft that comes back once the edit ends. */
    function addToKeptDraft(words: string): void {
        if (editing.value === null) return;

        editing.value = { ...editing.value, draft: under(editing.value.draft, words) };
    }

    function saveEdit(entry: NonNullable<ParkedEdit["entry"]>, body: string): void {
        const restore = (): void => {
            changeMessage(entry.id, { text: entry.text, isEdited: entry.isEdited });
            showToast(translate("chat.frontend.composables.message_edits.not_saved"), "danger");
            offerAgain(entry, body);
        };

        changeMessage(entry.id, { text: body, isEdited: true });
        useForm({ message: entry.id, body }).post(changeHref(), {
            only: isWindow ? [nameOf("newestEntries")] : [],
            async: true,
            preserveScroll: true,
            preserveState: true,
            onError: restore,
            onHttpException: () => {
                restore();

                return false;
            },
            onNetworkError: restore,
        });
    }

    /** Opens the change that did not arrive again with its words, unless another one is open or the message is gone. */
    function offerAgain(entry: NonNullable<ParkedEdit["entry"]>, body: string): void {
        const isShown = entries().some((shown) => shown.id === entry.id);

        if (editing.value === null && isShown) fillBox(body, { key: null, entry }, (next) => saveEdit(entry, next));
    }

    return {
        editingKey,
        isEditing,
        startEdit,
        editLast,
        saveChange,
        endEdit,
        openEdit,
        parkEdit,
        resumeEdit,
        addToKeptDraft,
    };
}

/** What a change needs of the message it is of. */
function partOf({ id, text, isEdited }: NonNullable<ParkedEdit["entry"]>): NonNullable<ParkedEdit["entry"]> {
    return { id, text, isEdited };
}
