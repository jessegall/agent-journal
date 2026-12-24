import { usePage } from "@inertiajs/vue3";
import { computed, watch, type ComputedRef } from "vue";
import { reloadAutomatically } from "@shared/automaticRequests";
import { dropFromTab, keepWithTab } from "@shared/tabProps";
import type { OpenChatData, OpenChatsPropsData, OpenConversationData } from "@generated/types/chat";

const CHATS = "openChats";
const CONVERSATIONS = "openConversations";

keepWithTab(CHATS, CONVERSATIONS, "chatChoices");

type OpenChatReads = {
    chats: ComputedRef<Record<string, OpenChatData | null>>;
    conversations: ComputedRef<Record<string, OpenConversationData | null>>;
};

/**
 * Reads the chats that stand open and the conversations that show, each once; from then on they are live. What no longer
 * stands open is forgotten, so nothing reads it again. A chat that is gone, or that the viewer may no longer see, is told.
 */
export function useOpenChatReads(options: {
    chatKeys: () => string[];
    conversationKeys: () => string[];
    onGone: (key: string) => void;
}): OpenChatReads {
    const page = usePage<OpenChatsPropsData>();
    const reading = new Set<string>();

    const chats = computed(() => page.props.openChats ?? {});
    const held = computed(() => page.props.openConversations ?? {});
    const conversations = computed(() => Object.fromEntries(Object.entries(held.value).filter(isWhole)));

    const missing = computed(() => [
        ...namesIn(
            CHATS,
            options.chatKeys().filter((key) => chats.value[key] === undefined),
        ),
        ...namesIn(
            CONVERSATIONS,
            options.conversationKeys().filter((key) => conversations.value[key] === undefined),
        ),
    ]);

    const unused = computed(() => [
        ...namesIn(
            CHATS,
            Object.keys(chats.value).filter((key) => !options.chatKeys().includes(key)),
        ),
        ...namesIn(
            CONVERSATIONS,
            Object.keys(held.value).filter((key) => !options.conversationKeys().includes(key)),
        ),
    ]);

    const gone = computed(() => options.chatKeys().filter((key) => chats.value[key] === null));

    watch([() => missing.value.join(), () => page.url], readMissing, { immediate: true });
    watch(() => unused.value.join(), dropUnused, { immediate: true });
    watch(() => gone.value.join(), reportGone, { immediate: true });

    function readMissing(): void {
        const names = missing.value.filter((name) => !reading.has(name));

        if (names.length === 0) return;

        names.forEach((name) => reading.add(name));
        reloadAutomatically({ only: names, onFinish: () => names.forEach((name) => reading.delete(name)) });
    }

    function dropUnused(): void {
        dropFromTab(unused.value);
    }

    function reportGone(): void {
        gone.value.forEach((key) => options.onGone(key));
    }

    return { chats, conversations };
}

function namesIn(sharedName: string, keys: string[]): string[] {
    return keys.map((key) => `${sharedName}.${key}`);
}

/** Whether all of a conversation is here; a live value may come before the rest of it does. */
function isWhole([, conversation]: [string, OpenConversationData | null]): boolean {
    return conversation === null || (conversation.conversation !== undefined && conversation.entries !== undefined);
}
