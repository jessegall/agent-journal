import { useForm } from "@inertiajs/vue3";
import { nextTick } from "vue";
import { addReaction, removeReaction } from "@generated/routes/chats/messages";
import type { ChatConversationData, ChatMessageEntryData } from "@generated/types/chat";
import { useConversationHost } from "../conversationHost";
import { isReactionGiven, pressReaction } from "../chatReactions";

/** Updates reactions immediately and restores them if the server refuses the change. */
export function useMessageReactions(
    conversation: () => ChatConversationData,
    changeMessage: (id: string, changes: Partial<ChatMessageEntryData>) => void,
    focus: () => void,
) {
    const { isWindow, nameOf } = useConversationHost();

    function react(entry: ChatMessageEntryData, reaction: string): void {
        if (!conversation().mayWrite) return;

        const message = { inbox: conversation().key, message: entry.id };
        const { reactions } = entry;
        const isGiven = isReactionGiven(reactions, reaction);
        const restore = (): void => changeMessage(entry.id, { reactions });
        const options = {
            preserveScroll: true,
            preserveState: true,
            preserveUrl: true,
            only: isWindow ? [nameOf("newestEntries")] : [],
            async: isWindow,
            onError: restore,
            onHttpException: restore,
            onNetworkError: restore,
        };
        changeMessage(entry.id, { reactions: pressReaction(reactions, reaction) });
        useForm({ reaction }).submit(isGiven ? removeReaction(message) : addReaction(message), options);
        void nextTick(focus);
    }

    return { react };
}
