import { onScopeDispose } from "vue";
import { openPopovers } from "@shared/openPopovers";

/** What closes on its own: whether an element lies in it, and how it closes, with Escape giving the focus back. */
type Dismissable = {
    isInside: (target: Node | null) => boolean;
    dismiss: () => void;
    close: () => void;
};

const OPEN_DIALOG = "[data-dialog-overlay]";

/**
 * Closes what lies open over the page, from `listen` until `forget`: on a press outside it, on Escape while nothing
 * opened after it, and once the page goes to another address. A dialog that opened after it, such as a question of
 * something in it, stands above it and leaves it open.
 */
export function useDismissal({ isInside, dismiss, close }: Dismissable) {
    const token = Symbol("open");
    let path = "";
    let dialogsBelow: Element[] = [];

    function laterDialogs(): Element[] {
        return [...document.querySelectorAll(OPEN_DIALOG)].filter((dialog) => !dialogsBelow.includes(dialog));
    }

    function isInLaterDialog(target: EventTarget | null): boolean {
        return target instanceof Node && laterDialogs().some((dialog) => dialog.contains(target));
    }

    function isInLaterPopover(target: EventTarget | null): boolean {
        return (
            !openPopovers.isTopmost(token) &&
            target instanceof Element &&
            target.closest("[data-popover-panel]") !== null
        );
    }

    function pressOutside(event: PointerEvent): void {
        const isAbove = isInLaterPopover(event.target) || isInLaterDialog(event.target);

        if (!isInside(event.target as Node) && !isAbove) dismiss();
    }

    function pressEscape(event: KeyboardEvent): void {
        if (event.key !== "Escape" || !openPopovers.isTopmost(token)) return;

        if (laterDialogs().length > 0) return;

        event.stopPropagation();
        close();
    }

    function leavePage(): void {
        if (window.location.pathname !== path) dismiss();
    }

    function listen(): void {
        path = window.location.pathname;
        dialogsBelow = [...document.querySelectorAll(OPEN_DIALOG)];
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
