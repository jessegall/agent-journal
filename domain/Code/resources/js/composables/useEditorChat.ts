import { router, useForm } from "@inertiajs/vue3";
import { computed, ref, type ComputedRef, type Ref } from "vue";
import type { CodeChatData, CodeChatPlaceData } from "@generated/types/code";

/** Work that waits for a chat, such as a comment that was written before one was chosen. */
type ChatWork = (chat: CodeChatData) => void;

/**
 * The chat that goes with the editor, and the choice of it. Work that needs a chat runs at once, or after somebody chose
 * one, so what was typed is not lost and nothing is pressed twice.
 */
export function useEditorChat(place: () => CodeChatPlaceData | null): {
    chosen: ComputedRef<CodeChatData | null>;
    isChoosing: Ref<boolean>;
    change: () => void;
    withChat: (work: ChatWork) => void;
    choose: (inboxId: string) => void;
} {
    const chosen = computed(() => place()?.chosen ?? null);
    const isChoosing = ref(false);
    const form = useForm({ inbox: "" });
    let waiting: ChatWork | null = null;

    function change(): void {
        waiting = null;
        isChoosing.value = true;
    }

    function withChat(work: ChatWork): void {
        if (chosen.value !== null) return work(chosen.value);

        waiting = work;
        isChoosing.value = true;
    }

    function choose(inboxId: string): void {
        const href = place()?.chooseHref;

        if (href === undefined) return;

        form.inbox = inboxId;
        const onSuccess = () => keepChoice(inboxId);

        form.post(href, { preserveState: true, preserveScroll: true, async: true, onSuccess });
    }

    // The editor of a chat shows that chat until another is chosen, which its address says from then on.
    function keepChoice(inboxId: string): void {
        if (chosen.value?.inboxId === inboxId) return runWaiting();

        router.reload({ data: { chat: "chosen" }, only: ["chatPlace", "place"], onSuccess: runWaiting });
    }

    function runWaiting(): void {
        const work = waiting;

        waiting = null;

        if (chosen.value !== null) work?.(chosen.value);
    }

    return { chosen, isChoosing, change, withChat, choose };
}
