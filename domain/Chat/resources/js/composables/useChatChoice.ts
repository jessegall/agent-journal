import { computed, reactive, watch } from "vue";
import type { ChatLayoutData } from "@generated/types/chat";

/**
 * Whether the dialog that asks how a chat goes on stands over it. It opens for a chat whose server offers the choice and
 * is not starting, stays closed once closed until the page is left, and comes back once when a message is typed.
 */
export function useChatChoice(layout: () => ChatLayoutData) {
    const offered = reactive(new Set<string>());
    const closed = reactive(new Set<string>());
    const reminded = reactive(new Set<string>());
    const broughtBack = reactive(new Set<string>());

    const isOpen = computed(() => offered.has(layout().currentKey) && !closed.has(layout().currentKey));
    const isBroughtBack = computed(() => broughtBack.has(layout().currentKey));

    watch(
        () => [layout().currentKey, layout().notice] as const,
        ([key, notice]) => {
            if (!notice?.choice) offered.delete(key);
            else if (!notice.isBusy) offered.add(key);
        },
        { immediate: true },
    );

    function close(): void {
        closed.add(layout().currentKey);
    }

    function type(text: string): void {
        const key = layout().currentKey;

        if (!closed.has(key) || (reminded.has(key) && text.length !== 1)) return;

        reminded.add(key);
        broughtBack.add(key);
        closed.delete(key);
    }

    return { isOpen, isBroughtBack, close, type };
}
