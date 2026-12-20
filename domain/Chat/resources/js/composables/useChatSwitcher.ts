import { router, usePage } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, ref, watch } from "vue";
import type { ChatSwitcherData } from "@generated/types/chat";

/**
 * The milliseconds the list waits after the last keystroke before it reads the chats that hold the words.
 */
export const FIND_DEBOUNCE_MS = 200;

/**
 * The words typed into the list of chats and the chats the server listed for them. The server answers a partial reload
 * of the page's chatSwitcher prop; a newer read replaces the one on its way.
 */
export function useChatSwitcher() {
    const page = usePage<{ chatSwitcher?: ChatSwitcherData }>();
    const words = ref("");
    const isLoading = ref(false);
    const typed = computed(() => words.value.trim());
    const choices = computed(() => page.props.chatSwitcher ?? null);
    let current = 0;
    let cancelRead: (() => void) | null = null;
    let timer: ReturnType<typeof setTimeout> | undefined;

    function read(): void {
        const requested = ++current;
        const find = typed.value;

        cancelRead?.();
        isLoading.value = true;

        router.reload({
            only: ["chatSwitcher"],
            data: find === "" ? {} : { find },
            preserveUrl: true,
            showProgress: false,
            preserveErrors: true,
            onCancelToken: (token) => (cancelRead = token.cancel),
            onFinish: () => requested === current && (isLoading.value = false),
        });
    }

    /**
     * Reads the chats the list shows at its start, with no words.
     */
    function start(): void {
        clearTimeout(timer);
        words.value = "";
        read();
    }

    watch(typed, () => {
        clearTimeout(timer);
        timer = setTimeout(read, FIND_DEBOUNCE_MS);
    });

    onBeforeUnmount(() => clearTimeout(timer));

    return { words, typed, choices, isLoading, start };
}
