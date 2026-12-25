import { onScopeDispose } from "vue";
import { openPopovers } from "@shared/openPopovers";

/** What closes on its own: whether an element lies in it, and how it closes, with Escape giving the focus back. */
type Dismissable = {
    isInside: (target: Node | null) => boolean;
    dismiss: () => void;
    close: () => void;
};

/**
 * Closes what lies open over the page, from `listen` until `forget`: on a press outside it, on Escape while nothing
 * opened after it, and once the page goes to another address.
 */
export function useDismissal({ isInside, dismiss, close }: Dismissable) {
    const token = Symbol("open");
    let path = "";

    function isInLaterPopover(target: EventTarget | null): boolean {
        return (
            !openPopovers.isTopmost(token) &&
            target instanceof Element &&
            target.closest("[data-popover-panel]") !== null
        );
    }

    function pressOutside(event: PointerEvent): void {
        if (!isInside(event.target as Node) && !isInLaterPopover(event.target)) dismiss();
    }

    function pressEscape(event: KeyboardEvent): void {
        if (event.key !== "Escape" || !openPopovers.isTopmost(token)) return;

        event.stopPropagation();
        close();
    }

    function leavePage(): void {
        if (window.location.pathname !== path) dismiss();
    }

    function listen(): void {
        path = window.location.pathname;
        openPopovers.add(token);
        window.addEventListener("pointerdown", pressOutside, true);
        window.addEventListener("keydown", pressEscape, true);
        document.addEventListener("inertia:navigate", leavePage);
    }

    function forget(): void {
        openPopovers.remove(token);
        window.removeEventListener("pointerdown", pressOutside, true);
        window.removeEventListener("keydown", pressEscape, true);
        document.removeEventListener("inertia:navigate", leavePage);
    }

    onScopeDispose(forget);

    return { listen, forget };
}
