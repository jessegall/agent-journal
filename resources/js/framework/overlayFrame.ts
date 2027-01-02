import { journalEcho } from "@shared/echo";
import { opensOverPage, tellAround } from "@shared/overlay";
import { closeWhenLedAway } from "./overlayVisits";

/** What handles Escape itself while it is shown, so the key is not the frame's. */
const HOLDS_ESCAPE = '[role="dialog"], [role="alertdialog"], [role="menu"], [role="listbox"], [data-holds-escape]';

/**
 * What the page in the frame over another page does by itself: Escape closes it, and its connection is closed with it.
 * A page it may not show, loaded whole, is handed to the page around it.
 */
export function startOverlayFrame(): () => void {
    // Runs before anything on the page closes by the same key, while that still stands.
    const closeOnEscape = (event: KeyboardEvent): void => {
        if (event.key === "Escape" && !event.defaultPrevented && !isEscapeHeld()) {
            tellAround({ overlay: "close" });
        }
    };
    const leave = (): void => journalEcho().disconnect();
    const stopWatching = closeWhenLedAway();
    const { pathname, search, href } = window.location;

    if (!opensOverPage(href)) tellAround({ overlay: "go", href: pathname + search, isOwnPage: false });

    window.addEventListener("keydown", closeOnEscape, true);
    window.addEventListener("pagehide", leave);

    return () => {
        stopWatching();
        window.removeEventListener("keydown", closeOnEscape, true);
        window.removeEventListener("pagehide", leave);
    };
}

/** Whether something one can see takes the key: a menu that is closed stands on the page already, and takes none. */
function isEscapeHeld(): boolean {
    return [...document.querySelectorAll(HOLDS_ESCAPE)].some((holder) => holder.checkVisibility());
}
