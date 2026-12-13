import { router } from "@inertiajs/vue3";
import { ref, shallowRef } from "vue";
import type { PageActionData, RecordActionsData } from "@/generated/types/core";

/**
 * An item opened for its context menu: the key of its record and the element that carries it.
 */
export type ContextSurface = { key: string; element: HTMLElement };

export type ContextMenuStatus = "loading" | "ready" | "failed";

/** The only places the browser's own menu stays: text being edited, for its spelling fixes and paste. */
const NATIVE_MENU = 'input, textarea, select, [contenteditable="true"], [contenteditable=""], [data-native-menu]';

/**
 * Whether the event fell in text being edited, where the browser's own menu stays.
 */
export function keepsBrowserMenu(event: Event): boolean {
    return event.target instanceof Element && event.target.closest(NATIVE_MENU) !== null;
}

/**
 * The item an event fell in, the innermost one marked with a context menu; none in text being edited.
 */
export function surfaceOf(event: Event): ContextSurface | null {
    const element = event.target instanceof Element ? event.target : null;
    const surface = element?.closest<HTMLElement>("[data-context-menu]") ?? null;
    const key = surface?.dataset.contextMenu;

    if (surface === null || !key || keepsBrowserMenu(event)) {
        return null;
    }

    return { key, element: surface };
}

/** A record's actions as its menu lists them: the leading ones first. */
function inMenuOrder(offered: RecordActionsData | undefined): PageActionData[] {
    if (offered === undefined) return [];

    return [...offered.primaryActions, ...offered.actions, ...(offered.delete ? [offered.delete] : [])];
}

/**
 * The list page's one context menu: the item it is open on and the actions of its record, read from the page's
 * recordActions prop by a partial reload. An answer for an item no longer open is dropped.
 */
export function useContextMenu() {
    const surface = shallowRef<ContextSurface | null>(null);
    const status = ref<ContextMenuStatus>("loading");
    const actions = shallowRef<PageActionData[]>([]);
    let generation = 0;

    function close(): void {
        generation++;
        surface.value = null;
        actions.value = [];
    }

    function read(opened: ContextSurface): void {
        const requested = ++generation;
        surface.value = opened;
        status.value = "loading";
        actions.value = [];

        router.reload({
            only: ["recordActions"],
            data: { record: opened.key },
            preserveUrl: true,
            preserveErrors: true,
            onSuccess: (page) => {
                if (requested !== generation) return;
                actions.value = inMenuOrder(page.props.recordActions as RecordActionsData | undefined);
                status.value = "ready";
            },
            onError: () => {
                if (requested === generation) status.value = "failed";
            },
        });
    }

    return { surface, status, actions, read, close };
}
