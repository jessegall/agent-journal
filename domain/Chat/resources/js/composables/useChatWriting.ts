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
import { useSendQueue } from "./useSendQueue";

type ChatWritingOptions = {
    props: Pick<ChatShowPage, "conversation" | "agentTurn">;
    entries: () => readonly ChatEntry[];
    changeMessage: ReturnType<typeof useChatEntries>["changeMessage"];
    hasReply: () => boolean;
    focus: () => void;
    onSend: () => void;
};

export type ChatWritingState = ReturnType<typeof useChatWriting>;

/**
 * All that the message box of a chat writes: the draft with its files and the message it answers, the change of a sent
 * message, the messages on their way, and the stop of the agent's turn, which a message sent after it waits for.
 */
export function useChatWriting({ props, entries, changeMessage, hasReply, focus, onSend }: ChatWritingOptions) {
    const { isWindow, nameOf } = useConversationHost();
    const stopping = useForm({});

    const queue = useSendQueue({
        chatKey: () => props.conversation.key,
        entries,
        changeMessage,
        editingKey: () => edits.editingKey.value,
        hasReply,
        afterStop,
        onSend,
    });

    const { body, files, holdsUnsent } = queue;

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

    const { holdsElsewhere } = useDraft(() => props.conversation.key, {
        body,
        files,
        replyingTo: draft.replyingTo,
        isEditing: edits.isEditing,
        parkEdit: edits.parkEdit,
        resumeEdit: edits.resumeEdit,
        addToKeptDraft: edits.addToKeptDraft,
    });

    const { react } = useMessageReactions(() => props.conversation, changeMessage, focus);

    const shownStop = computed(() => {
        const { stop } = props.agentTurn;

        return stop && { ...stop, isRequested: stop.isRequested || stopping.processing };
    });

    const shownTurn = computed(() => ({ ...props.agentTurn, stop: shownStop.value }));
    const typedWords = computed(() => (edits.isEditing.value || files.value.length > 0 ? "" : body.value));
    const isDraftKept = computed(() => !edits.isEditing.value && draft.replyingTo.value === null);

    const hasUnsaved = computed(() => files.value.length > 0 || holdsElsewhere.value || holdsUnsent.value);

    function stopTurn(): void {
        const { stop } = props.agentTurn;

        if (!stop) return;

        stopping.post(stop.url, {
            only: isWindow ? [nameOf("agentTurn"), nameOf("agentBar")] : [],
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
        shownStop,
        shownTurn,
        typedWords,
        isDraftKept,
        hasUnsaved,
        stopTurn,
    };
}
