import { useHttp } from "@inertiajs/vue3";
import { onBeforeUnmount, onMounted, watch, type Ref } from "vue";
import type { ChatEntryData } from "@generated/types/chat";
import { read as readMessages } from "@generated/routes/chats";

/** For how long a reply stands on the screen before it counts as seen, in milliseconds. */
const SEEN_AFTER = 600;

/** How far a reply has to reach into the list, from below and from above. */
const EDGE = "-48px 0px";

/**
 * Says which replies the reader missed until now were on the screen: those that stood in the list for a moment while
 * the page was visible, sent together.
 */
export function useMissedReplies(
    chatKey: () => string,
    entries: () => readonly ChatEntryData[],
    list: Ref<HTMLElement | null>,
): void {
    const reading = useHttp<{ messages: string[] }>({ messages: [] });
    const seenIds = new Set<string>();
    const inView = new Set<string>();
    let observer: IntersectionObserver | null = null;
    let timer: number | undefined;

    function watchReplies(): void {
        observer?.disconnect();
        window.clearTimeout(timer);
        inView.clear();
        observer = new IntersectionObserver(noteView, { root: list.value, rootMargin: EDGE });

        for (const { id, isMissed } of entries()) {
            const reply = isMissed && !seenIds.has(id) ? document.getElementById(`message-${id}`) : null;

            if (reply !== null) observer.observe(reply);
        }
    }

    function noteView(changes: IntersectionObserverEntry[]): void {
        for (const { target, isIntersecting } of changes) {
            const id = target.id.slice("message-".length);

            if (isIntersecting) inView.add(id);
            else inView.delete(id);
        }

        waitUntilSeen();
    }

    function waitUntilSeen(): void {
        window.clearTimeout(timer);

        if (inView.size > 0 && document.visibilityState === "visible") timer = window.setTimeout(tellSeen, SEEN_AFTER);
    }

    function tellSeen(): void {
        const messages = [...inView];

        for (const id of messages) {
            seenIds.add(id);
            inView.delete(id);
        }

        reading.messages = messages;
        reading.post(readMessages(chatKey()).url).catch(() => messages.forEach((id) => seenIds.delete(id)));
    }

    onMounted(() => document.addEventListener("visibilitychange", waitUntilSeen));
    watch([entries, list], watchReplies, { immediate: true, flush: "post" });

    onBeforeUnmount(() => {
        document.removeEventListener("visibilitychange", waitUntilSeen);
        window.clearTimeout(timer);
        observer?.disconnect();
    });
}
