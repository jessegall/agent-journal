import { router, useHttp } from "@inertiajs/vue3";
import { onBeforeUnmount, onMounted, watch } from "vue";
import { leave, mark } from "@generated/routes/waitingChatPage";
import { useViewerEvent } from "@shared/useViewerEvent";

/** What a page waits for: a chat in the project, or in a new one when it is empty, while its command holds. */
export interface WaitingPage {
    project: string;
    until: string | null;
}

/**
 * Notifies the journal that this page shows a command and waits for its chat, until it is left or closed, and takes the
 * page to the chat of a project it waits for.
 */
export function useWaitingPage(page: () => WaitingPage | null): void {
    const request = useHttp<WaitingPage>({ project: "", until: null });
    let marked: string | null = null;

    useViewerEvent<{ project: string; href: string }>(".WaitingPageChatShown", ({ project, href }) => {
        if (project === marked) router.visit(href);
    });

    watch(() => JSON.stringify(page()), update);

    onMounted(() => {
        update();
        window.addEventListener("pagehide", remove);
    });

    onBeforeUnmount(() => {
        window.removeEventListener("pagehide", remove);
        remove();
    });

    function update(): void {
        const next = page();

        if (marked !== null && marked !== next?.project) remove();

        if (!next) return;

        marked = next.project;
        request.project = next.project;
        request.until = next.until;
        void request.post(mark().url);
    }

    /** A beacon still leaves while the tab closes, and needs no answer. */
    function remove(): void {
        if (marked === null) return;

        const body = new FormData();
        body.set("project", marked);
        navigator.sendBeacon(leave().url, body);
        marked = null;
    }
}
