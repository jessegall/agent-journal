import { router } from "@inertiajs/vue3";
import { ref, shallowRef } from "vue";
import type { MenuData, MenuReplyData, PageActionData, PageMenuActionData } from "@/generated/types/core";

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

/** The page actions of a menu, group after group, as the menu lists them: the delete last. */
function pageActionsOf(menu: MenuData | null): PageActionData[] {
    if (menu === null) return [];

    return menu.groups
        .flatMap((group) => group.items)
        .flatMap((item) => (item.action?.type === "page" ? [(item.action as PageMenuActionData).page] : []));
}

/** The mark of a menu split at its first slash: its key and its subject. */
function splitMark(mark: string): { key: string; subject: string } {
    const slash = mark.indexOf("/");

    return slash === -1 ? { key: mark, subject: "" } : { key: mark.slice(0, slash), subject: mark.slice(slash + 1) };
}

/**
 * The list page's one context menu: the item it is open on and the menu the server sends for its mark, read from the
 * shared menuReply prop by a partial reload. A reply to an earlier opening, or of another mark, is never taken.
 */
export function useContextMenu() {
    const surface = shallowRef<ContextSurface | null>(null);
    const status = ref<ContextMenuStatus>("loading");
    const actions = shallowRef<PageActionData[]>([]);
    const forms = shallowRef<MenuData["forms"]>([]);
    let generation = 0;

    function close(): void {
        generation++;
        surface.value = null;
        actions.value = [];
        forms.value = [];
    }

    function read(opened: ContextSurface): void {
        const requested = ++generation;
        surface.value = opened;
        status.value = "loading";
        actions.value = [];

        const opening = `${Date.now()}-${requested}`;
        const { key, subject } = splitMark(opened.key);

        router.reload({
            only: ["menuReply"],
            data: { menuTarget: opened.key, menuOpening: opening },
            preserveUrl: true,
            preserveErrors: true,
            onSuccess: (page) => {
                const reply = page.props.menuReply as MenuReplyData | undefined;
                const isReplyToOpening =
                    requested === generation &&
                    reply?.opening === opening &&
                    reply.key === key &&
                    reply.subject === decodeURIComponent(subject);

                if (!isReplyToOpening) return;

                actions.value = pageActionsOf(reply.menu);
                forms.value = reply.menu?.forms ?? [];
                status.value = reply.status === "ready" ? "ready" : "failed";
            },
            onError: () => {
                if (requested === generation) status.value = "failed";
            },
        });
    }

    return { surface, status, actions, forms, read, close };
}
