import { router, usePage } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, ref, watch } from "vue";
import type { ChatSwitcherData } from "@generated/types/chat";

/**
 * The milliseconds the list waits after the last keystroke before it reads the chats that hold the words.
 */
export const FIND_DEBOUNCE_MS = 200;

/** Where a list of chats is read: the prop that holds it and the field with the words typed. */
type ChatListSource = { prop: "chatSwitcher" | "chatChoices"; field: string };

/** The list on the page of a chat, which leaves out the chat of that page. */
const OF_CHAT_PAGE: ChatListSource = { prop: "chatSwitcher", field: "find" };

/** The list to open a chat from over any page. */
export const OVER_ANY_PAGE: ChatListSource = { prop: "chatChoices", field: "findChat" };

/**
 * The words typed into the list of chats and the chats the server listed for them. The server answers a partial reload
 * of the prop that holds the list; a newer read replaces the one on its way.
 */
export function useChatSwitcher(source: ChatListSource = OF_CHAT_PAGE) {
    const page = usePage<{ chatSwitcher?: ChatSwitcherData; chatChoices?: ChatSwitcherData }>();
    const words = ref("");
    const isLoading = ref(false);
    const typed = computed(() => words.value.trim());
    const choices = computed(() => page.props[source.prop] ?? null);
    let current = 0;
    let cancelRead: (() => void) | null = null;
    let timer: ReturnType<typeof setTimeout> | undefined;

    function read(): void {
        const requested = ++current;
        const find = typed.value;

        cancelRead?.();
        isLoading.value = true;

        router.reload({
            only: [source.prop],
            data: find === "" ? {} : { [source.field]: find },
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
