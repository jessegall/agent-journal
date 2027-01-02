import { useForm } from "@inertiajs/vue3";
import { computed, watch } from "vue";
import type { ChatShowPage } from "@generated/types/chat";
import type { ChatEntry } from "../chatEntries";
import { useConversationHost } from "../conversationHost";
import type { useChatEntries } from "./useChatEntries";
import { useDraft } from "./useDraft";
import { useMessageDraft } from "./useMessageDraft";
import { useMessageEdits } from "./useMessageEdits";
import { useMessageReactions } from "./useMessageReactions";
import { useNewestState } from "./useNewestState";
import { useSendQueue } from "./useSendQueue";

type ChatWritingOptions = {
    props: Pick<ChatShowPage, "conversation" | "agentTurn" | "agentBar" | "composerTop">;
    entries: () => readonly ChatEntry[];
    changeMessage: ReturnType<typeof useChatEntries>["changeMessage"];
    focus: () => void;
    onSend: () => void;
};

export type ChatWritingState = ReturnType<typeof useChatWriting>;

/**
 * All that the message box of a chat writes: the draft with its files and the message it answers, the change of a sent
 * message, the messages on their way, and the stop of the agent's turn, which a message sent after it waits for.
 */
export function useChatWriting({ props, entries, changeMessage, focus, onSend }: ChatWritingOptions) {
    const { nameOf } = useConversationHost();
    const stopping = useForm({});

    const queue = useSendQueue({
        chatKey: () => props.conversation.key,
        entries,
        changeMessage,
        editingKey: () => edits.editingKey.value,
        afterStop,
        onSend,
        seen: () => props.composerTop.flatMap((top) => top.seen),
    });

    const { body, files, losesUnsent, isUploading } = queue;

    const draft = useMessageDraft({
        entries,
        mayWrite: () => props.conversation.mayWrite,
        body,
        files,
        focus,
        queue,
    });

    const edits = useMessageEdits({
        changeHref: () => props.conversation.changeMessageHref,
        entries,
        changeMessage,
        body,
        focus,
        queue,
    });

    const { losesFiles } = useDraft(() => props.conversation.key, {
        body,
        files,
        replyingTo: draft.replyingTo,
        isEditing: edits.isEditing,
        openEdit: edits.openEdit,
        parkEdit: edits.parkEdit,
        resumeEdit: edits.resumeEdit,
        addToKeptDraft: edits.addToKeptDraft,
    });

    const { react } = useMessageReactions(() => props.conversation, changeMessage, focus);

    const shownBar = useNewestState(
        nameOf("agentBar"),
        () => props.conversation.key,
        () => props.agentBar,
    );
    const newestTurn = useNewestState(
        nameOf("agentTurn"),
        () => props.conversation.key,
        () => props.agentTurn,
    );

    const shownStop = computed(() => {
        const { stop } = newestTurn.value;

        return stop && { ...stop, isRequested: stop.isRequested || stopping.processing };
    });

    const shownTurn = computed(() => ({ ...newestTurn.value, stop: shownStop.value }));
    const typedWords = computed(() => (edits.isEditing.value || files.value.length > 0 ? "" : body.value));
    const hasUnkeptFiles = computed(() => losesFiles.value || losesUnsent.value);

    function stopTurn(): void {
        const { stop } = newestTurn.value;

        if (!stop) return;

        stopping.post(stop.url, {
            only: [nameOf("agentTurn"), nameOf("agentBar")],
            async: true,
            preserveScroll: true,
            preserveState: true,
        });
    }

    function afterStop(goOn: () => void): void {
        if (!stopping.processing) return goOn();

        watch(() => stopping.processing, goOn, { once: true });
    }

    return {
        ...queue,
        ...draft,
        ...edits,
        react,
        shownBar,
        shownStop,
        shownTurn,
        typedWords,
        hasUnkeptFiles,
        isUploading,
        stopTurn,
    };
}
