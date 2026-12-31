const OPEN_OVERLAY = '[role="dialog"], [role="alertdialog"], [role="menu"]';

/** Whether something lies over the page that takes the keys itself; a menu that was closed stays on the page unseen. */
export function isCovered(): boolean {
    return openOverlays().length > 0;
}

/** Whether Escape pressed on the element is taken by something that lies over the page. */
export function takesEscape(from: Element): boolean {
    return openOverlays().some((overlay) => isReached(overlay, from));
}

function openOverlays(): Element[] {
    return [...document.querySelectorAll(OPEN_OVERLAY)].filter((overlay) => overlay.checkVisibility());
}

/** A dialog closes by Escape only from the part of the page it covers, or with the focus nowhere. */
function isReached(overlay: Element, from: Element): boolean {
    const dialog = overlay.closest("[data-dialog-overlay]");

    return dialog === null || from === document.body || dialog.parentElement?.contains(from) === true;
}
