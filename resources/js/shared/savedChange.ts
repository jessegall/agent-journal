import { router } from "@inertiajs/vue3";
import type { Page, RequestPayload } from "@inertiajs/core";
import { onBeforeUnmount, ref, type Ref } from "vue";

/** Where a save is: under way, just done, or neither. */
export type SaveStatus = "idle" | "saving" | "saved";

/** Where a change goes, what it sends, and the props the page reads again after it: without them, what it changed. */
export type ChangeRequest = {
    href: string;
    data: RequestPayload;
    only?: string[];
};

/** A change that is saved at once. */
export type SavedChange = {
    /** What is sent, read only once its turn comes, as the change before it may have altered the page. */
    request: () => ChangeRequest;
    /** Hears where the save is. */
    show: (status: SaveStatus) => void;
    /** Takes the page that came back; false when that page says the change was refused. */
    take: (page: Page) => boolean;
    /** Hears why the change was refused. */
    refuse: (reason: string) => void;
};

/** How long Saved shows. */
export const SAVED_SHOWN_FOR = 1500;

/** How long a text waits after the last key before it saves. */
export const TYPING_PAUSE = 600;

/**
 * A line of changes for one page. One is sent at a time, so an older answer never lands over a newer one, and a change
 * goes on when the user opens another page.
 */
export function createChangeQueue(): (change: SavedChange) => void {
    const waiting: SavedChange[] = [];

    function sendFirst(): void {
        const change = waiting[0];
        if (change === undefined) return;

        const { href, data, only = [] } = change.request();
        let isSaved = false;

        change.show("saving");

        router.post(href, data, {
            only,
            async: true,
            preserveScroll: true,
            preserveState: true,
            onSuccess: (page) => (isSaved = change.take(page)),
            onError: (errors) => change.refuse(Object.values(errors)[0] ?? ""),
            onFinish: () => {
                change.show(isSaved ? "saved" : "idle");
                waiting.shift();
                sendFirst();
            },
        });
    }

    return (change) => {
        waiting.push(change);
        change.show("saving");

        if (waiting.length === 1) sendFirst();
    };
}

/** Where a save is, which goes quiet a moment after it is done. */
export function useSaveStatus(): { status: Ref<SaveStatus>; show: (status: SaveStatus) => void } {
    const status = ref<SaveStatus>("idle");
    let timer: ReturnType<typeof setTimeout> | undefined;

    onBeforeUnmount(() => clearTimeout(timer));

    function show(next: SaveStatus): void {
        clearTimeout(timer);
        status.value = next;

        if (next === "saved") timer = setTimeout(() => (status.value = "idle"), SAVED_SHOWN_FOR);
    }

    return { status, show };
}
