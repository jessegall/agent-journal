import { currentProjectHeaders } from "@/composables/useProject";
import { useHttp } from "@inertiajs/vue3";
import { onPurge } from "@shared/protectedView";
import { onScopeDispose, ref, shallowRef } from "vue";
import type { LayoutMenuData } from "@shared/CoreTypes";
import type { RecordMenuReplyData, RecordMenuTargetData } from "@generated/types/shell";
import { menu as menuRoute } from "@/routes/records";

/**
 * A record surface opened for its context menu: the menu target it names and the element that carries it.
 */
export type ContextSurface = { target: RecordMenuTargetData; element: HTMLElement };

export type ContextMenuStatus = "loading" | "ready" | "unavailable" | "failed";

/** The only places the browser's own menu stays: text being edited, for its spelling fixes and paste. */
const NATIVE_MENU = 'input, textarea, select, [contenteditable="true"], [contenteditable=""], [data-native-menu]';

/**
 * Whether the event fell in text being edited, where the browser's own menu stays; everywhere else in the app it is
 * switched off.
 */
export function keepsBrowserMenu(event: Event): boolean {
    return event.target instanceof Element && event.target.closest(NATIVE_MENU) !== null;
}

/**
 * The record surface an event fell in, the innermost one marked with a context menu; none in text being edited.
 */
export function surfaceOf(event: Event): ContextSurface | null {
    const element = event.target instanceof Element ? event.target : null;
    const surface = element?.closest<HTMLElement>("[data-context-menu]") ?? null;

    if (surface === null || keepsBrowserMenu(event)) {
        return null;
    }

    const { contextMenu, contextType, contextId } = surface.dataset;

    if (!contextMenu || !contextType || !contextId) {
        return null;
    }

    return { target: { key: contextMenu, type: contextType, id: contextId }, element: surface };
}

/**
 * One context menu for the whole app: the surface it is open on, its read as it goes and the menu it read. Each open
 * starts a new read; an answer for a surface no longer open is dropped.
 */
export function useContextMenu() {
    const surface = shallowRef<ContextSurface | null>(null);
    const status = ref<ContextMenuStatus>("loading");
    const menu = shallowRef<LayoutMenuData | null>(null);
    let generation = 0;
    const reading = useHttp<RecordMenuTargetData, RecordMenuReplyData>({ key: "", type: "", id: "" });

    function close(): void {
        generation++;
        reading.cancel();
        surface.value = null;
        menu.value = null;
    }

    const stop = onPurge(close);
    onScopeDispose(stop);
    onScopeDispose(close);

    async function read(opened: ContextSurface): Promise<void> {
        const requested = ++generation;
        reading.cancel();
        surface.value = opened;
        status.value = "loading";
        menu.value = null;

        let unavailable = false;

        try {
            const reply = await reading.transform(() => opened.target).get(menuRoute().url, {
                headers: currentProjectHeaders(),
                onHttpException: (response) => {
                    unavailable = [401, 403, 404].includes(response.status);
                },
            });

            if (requested !== generation) return;
            menu.value = reply.menu;
            status.value = reply.menu ? "ready" : "unavailable";
        } catch {
            if (requested === generation) status.value = unavailable ? "unavailable" : "failed";
        }
    }

    return { surface, status, menu, read, close };
}
