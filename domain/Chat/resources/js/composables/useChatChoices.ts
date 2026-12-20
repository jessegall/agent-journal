import { router, usePage } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, ref, watch } from "vue";
import type { ChatChoicesData } from "@generated/types/chat";

/**
 * The milliseconds the list waits after the last keystroke before it reads the chats that hold the words.
 */
export const FIND_DEBOUNCE_MS = 200;

/**
 * The words typed into the list of chats and the chats the server listed for them. The server answers a partial reload
 * of the page's chatChoices prop; a newer read replaces the one on its way.
 */
export function useChatChoices() {
    const page = usePage<{ chatChoices?: ChatChoicesData }>();
    const words = ref("");
    const isLoading = ref(false);
    const typed = computed(() => words.value.trim());
    const choices = computed(() => page.props.chatChoices ?? null);
    let current = 0;
    let cancelRead: (() => void) | null = null;
    let timer: ReturnType<typeof setTimeout> | null = null;

    function read(): void {
        const requested = ++current;
        const find = typed.value;

        cancelRead?.();
        isLoading.value = true;

        router.reload({
            only: ["chatChoices"],
            data: find === "" ? {} : { find },
            preserveUrl: true,
            showProgress: false,
            preserveErrors: true,
            onCancelToken: (token) => (cancelRead = token.cancel),
            onFinish: () => requested === current && (isLoading.value = false),
        });
    }

    function stopWaiting(): void {
        if (timer !== null) {
            clearTimeout(timer);
            timer = null;
        }
    }

    /**
     * Reads the chats the list shows at its start, with no words.
     */
    function start(): void {
        stopWaiting();
        words.value = "";
        read();
    }

    watch(typed, () => {
        stopWaiting();
        timer = setTimeout(read, FIND_DEBOUNCE_MS);
    });

    onBeforeUnmount(stopWaiting);

    return { words, typed, choices, isLoading, start };
}
