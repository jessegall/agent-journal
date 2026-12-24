import { useForm } from "@inertiajs/vue3";
import { computed, nextTick, shallowRef, type Ref } from "vue";
import { update as updateMessage } from "@generated/routes/chats/messages";
import type { ChatEntryData } from "@generated/types/chat";
import { useConversationHost } from "../conversationHost";
import type { useSendQueue } from "./useSendQueue";

type EditedMessage = {
    key: string | null;
    draft: string;
    save: (body: string) => void;
};

type MessageEditsOptions = {
    chatKey: () => string;
    entries: () => readonly ChatEntryData[];
    changeEntry: (id: string, changes: Partial<ChatEntryData>) => void;
    body: Ref<string>;
    focus: () => void;
    queue: Pick<ReturnType<typeof useSendQueue>, "sendingEntry" | "lastUnsent" | "changeUnsent" | "resume">;
};

/** Edits a sent or queued message and restores the draft when the edit ends. */
export function useMessageEdits({ chatKey, entries, changeEntry, body, focus, queue }: MessageEditsOptions) {
    const { sendingEntry, lastUnsent, changeUnsent, resume } = queue;
    const { isWindow, nameOf } = useConversationHost();
    const editing = shallowRef<EditedMessage | null>(null);
    const editingKey = computed(() => editing.value?.key);
    const isEditing = computed(() => editing.value !== null);

    function startEdit(entry: ChatEntryData): void {
        const message = sendingEntry(entry.id);

        if (message !== undefined) return startChange(message);

        fillBox(entry.text, null, (body) => saveEdit(entry, body));
    }

    function startChange({ key, body }: { key: string; body: string }): void {
        fillBox(body, key, (changed) => changeUnsent(key, changed));
    }

    function fillBox(text: string, key: string | null, save: (body: string) => void): void {
        editing.value = { key, save, draft: editing.value?.draft ?? body.value };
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

    function saveEdit(entry: ChatEntryData, body: string): void {
        const restore = (): void => changeEntry(entry.id, { text: entry.text, isEdited: entry.isEdited });

        changeEntry(entry.id, { text: body, isEdited: true });
        useForm({ body }).submit(updateMessage({ inbox: chatKey(), message: entry.id }), {
            only: isWindow ? [nameOf("newestEntries")] : [],
            async: isWindow,
            preserveScroll: true,
            preserveState: true,
            onError: restore,
            onHttpException: restore,
            onNetworkError: restore,
        });
    }

    function isViewerMessage(entry: ChatEntryData): boolean {
        return entry.isByViewer && entry.type === "message";
    }

    return { editingKey, isEditing, startEdit, editLast, saveChange, endEdit };
}
