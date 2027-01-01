import { usePage } from "@inertiajs/vue3";
import { computed, watch, type ComputedRef } from "vue";
import { keepWithTab } from "@shared/tabProps";
import type { OpenChatData, OpenChatsPropsData, OpenConversationData } from "@generated/types/chat";
import { useTabReads } from "@shared/useTabReads";

const CHATS = "openChats";
const CONVERSATIONS = "openConversations";

keepWithTab(CHATS, CONVERSATIONS, "chatChoices");

type OpenChatReads = {
    chats: ComputedRef<Record<string, OpenChatData | null>>;
    conversations: ComputedRef<Record<string, OpenConversationData | null>>;
};

/**
 * Reads the chats that stand open and the conversations that show. A chat that is gone, or that the viewer may no longer
 * see, is told.
 */
export function useOpenChatReads(options: {
    chatKeys: () => string[];
    conversationKeys: () => string[];
    onGone: (key: string) => void;
}): OpenChatReads {
    const page = usePage<OpenChatsPropsData>();

    const chats = computed(() => page.props.openChats ?? {});
    const held = computed(() => page.props.openConversations ?? {});
    const conversations = computed(() =>
        Object.fromEntries(Object.entries(held.value).filter(([, conversation]) => isWholeConversation(conversation))),
    );
    const gone = computed(() => options.chatKeys().filter((key) => chats.value[key] === null));

    useTabReads([
        { name: CHATS, shownKeys: options.chatKeys, heldKeys: () => Object.keys(chats.value) },
        {
            name: CONVERSATIONS,
            shownKeys: options.conversationKeys,
            heldKeys: () => Object.keys(held.value),
            wholeKeys: () => Object.keys(conversations.value),
        },
    ]);

    watch(() => gone.value.join(), reportGone, { immediate: true });

    function reportGone(): void {
        gone.value.forEach((key) => options.onGone(key));
    }

    return { chats, conversations };
}

/** Whether all of a conversation is here; a live value may come before the rest of it does. */
export function isWholeConversation(conversation: OpenConversationData | null): boolean {
    return conversation === null || (conversation.conversation !== undefined && conversation.entries !== undefined);
}
