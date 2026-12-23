import { useForm } from "@inertiajs/vue3";
import { nextTick } from "vue";
import { addReaction, removeReaction } from "@generated/routes/chats/messages";
import type { ChatConversationData, ChatEntryData } from "@generated/types/chat";
import { isReactionGiven, pressReaction } from "../chatReactions";

/** Updates reactions immediately and restores them if the server refuses the change. */
export function useMessageReactions(
    conversation: () => ChatConversationData,
    changeEntry: (id: string, changes: Partial<ChatEntryData>) => void,
    focus: () => void,
) {
    function react(entry: ChatEntryData, reaction: string): void {
        if (!conversation().mayWrite) return;

        const message = { inbox: conversation().key, message: entry.id };
        const { reactions } = entry;
        const isGiven = isReactionGiven(reactions, reaction);
        const restore = (): void => changeEntry(entry.id, { reactions });
        const options = {
            preserveScroll: true,
            preserveState: true,
            preserveUrl: true,
            only: ["entries"],
            onError: restore,
            onHttpException: restore,
            onNetworkError: restore,
        };
        changeEntry(entry.id, { reactions: pressReaction(reactions, reaction) });
        useForm({ reaction }).submit(isGiven ? removeReaction(message) : addReaction(message), options);
        void nextTick(focus);
    }

    return { react };
}
