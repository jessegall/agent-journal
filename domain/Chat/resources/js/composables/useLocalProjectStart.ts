import { router, useForm } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import type { LocalProjectStartData, NewChatFormData } from "@generated/types/chat";

const KEEPS_PAGE = { only: ["form"], preserveState: true, preserveScroll: true };

/**
 * Starting in a folder on your own machine: the command to run there is shown until a terminal opened the chat, which
 * then opens here too.
 */
export function useLocalProjectStart(form: () => NewChatFormData) {
    const creation = useForm({});
    const cancellation = useForm({});
    const connecting = computed(findConnecting);
    const isAwaitingChat = ref(connecting.value !== undefined);
    const shownStart = computed(() => connecting.value ?? (isAwaitingChat.value ? form().localStarts[0] : undefined));

    watch(() => form().startedChatHref, openStartedChat, { immediate: true });

    function findConnecting(): LocalProjectStartData | undefined {
        if (!form().isConnecting) return undefined;

        return form().localStarts.find((start) => Boolean(start.command || start.renewal));
    }

    function connect(start: LocalProjectStartData): void {
        creation
            .transform(() => ({ next: form().connectingHref }))
            .post(start.createHref, { ...KEEPS_PAGE, onSuccess: () => (isAwaitingChat.value = true) });
    }

    function cancel(): void {
        if (!connecting.value) return;

        isAwaitingChat.value = false;
        cancellation.delete(connecting.value.cancelHref, KEEPS_PAGE);
    }

    function openStartedChat(href: string | null): void {
        if (href && isAwaitingChat.value) router.visit(href);
    }

    return { shownStart, cancellation, connect, cancel };
}
