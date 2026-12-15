import { onBeforeUnmount, onMounted } from "vue";
import { router } from "@inertiajs/vue3";
import { read as readChat } from "@generated/routes/chats";

const FLUSH_DELAY = 200;

/**
 * Tells the server which messages of a chat the viewer has been shown, in the background and in batches, only while the
 * page is looked at. A message is told once; a failed batch is told again with the next one.
 */
export function useReadReceipts(chatKey: () => string): { show: (ids: readonly string[]) => void } {
    let waiting = new Set<string>();
    let told = new Set<string>();
    let toldChat = chatKey();
    let timer: ReturnType<typeof setTimeout> | null = null;
    let isSending = false;
    let hasSucceeded = false;

    function show(ids: readonly string[]): void {
        if (chatKey() !== toldChat) {
            toldChat = chatKey();
            told = new Set();
            waiting = new Set();
        }

        ids.filter((id) => !told.has(id)).forEach((id) => waiting.add(id));
        schedule();
    }

    function schedule(): void {
        if (waiting.size === 0 || timer !== null || isSending) return;

        timer = setTimeout(flush, FLUSH_DELAY);
    }

    function flush(): void {
        timer = null;

        if (waiting.size === 0 || isSending) return;

        if (document.visibilityState === "hidden") return;

        const batch = [...waiting];
        const address = readChat(toldChat);
        waiting = new Set();
        isSending = true;
        hasSucceeded = false;

        router.post(
            address.url,
            { messages: batch },
            {
                async: true,
                preserveScroll: true,
                preserveState: true,
                only: ["layout"],
                onSuccess: () => {
                    hasSucceeded = true;
                    batch.forEach((id) => told.add(id));
                },
                onError: () => batch.forEach((id) => waiting.add(id)),
                onCancel: () => batch.forEach((id) => waiting.add(id)),
                onFinish: () => {
                    isSending = false;

                    if (hasSucceeded) schedule();
                },
            },
        );
    }

    onMounted(() => document.addEventListener("visibilitychange", schedule));
    onBeforeUnmount(() => {
        document.removeEventListener("visibilitychange", schedule);

        if (timer !== null) clearTimeout(timer);
    });

    return { show };
}
