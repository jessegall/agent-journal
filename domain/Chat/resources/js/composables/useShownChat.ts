import { usePage } from "@inertiajs/vue3";
import { computed, type ComputedRef } from "vue";
import type { ChatConversationData, ChatLayoutData } from "@generated/types/chat";

/**
 * The key of the chat whose own page the viewer is on; null on any other page.
 */
export function useShownChat(): ComputedRef<string | null> {
    const page = usePage<{ conversation?: ChatConversationData; layout?: Partial<ChatLayoutData> }>();

    return computed(() => page.props.conversation?.key ?? page.props.layout?.currentKey ?? null);
}
