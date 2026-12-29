import { useHttp } from "@inertiajs/vue3";
import { onBeforeUnmount, onMounted } from "vue";
import { read as readMessages } from "@generated/routes/chats";

/** How long lines that come close together are gathered before they are reported, in milliseconds. */
const GATHER_MS = 500;

/**
 * Reports to the server which messages of others came in while the chat was open, so they count as read. Those that
 * come close together go in one request, and those that come while nobody looks at the page once somebody does.
 */
export function useReadLines(chatKey: () => string | null): (id: string) => void {
    const reading = useHttp<{ messages: string[] }>({ messages: [] });
    let waiting: { chat: string; ids: string[] } | null = null;
    let timer: number | undefined;

    onMounted(() => document.addEventListener("visibilitychange", reportSoon));
    onBeforeUnmount(() => {
        document.removeEventListener("visibilitychange", reportSoon);
        report();
    });

    function note(id: string): void {
        const chat = chatKey();

        if (chat === null) return;
        if (waiting !== null && waiting.chat !== chat) report();

        waiting = { chat, ids: [...(waiting?.ids ?? []), id] };
        reportSoon();
    }

    function reportSoon(): void {
        window.clearTimeout(timer);

        if (waiting !== null && !document.hidden) timer = window.setTimeout(report, GATHER_MS);
    }

    function report(): void {
        window.clearTimeout(timer);

        if (waiting === null || document.hidden) return;

        const { chat, ids } = waiting;

        waiting = null;
        reading.messages = ids;
        // Reported once: a line that was not is still unread on the server, so the next visit reads it.
        reading.post(readMessages(chat).url).catch(() => undefined);
    }

    return note;
}
