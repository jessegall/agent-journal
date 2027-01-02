export const OVERLAY_LAYER_ID = "overlay-layer";

/**
 * Where an overlay mounts: the shell's overlay layer when the page sits in the shell, else the body.
 */
export function overlayTarget(): string {
    return document.getElementById(OVERLAY_LAYER_ID) === null ? "body" : `#${OVERLAY_LAYER_ID}`;
}

/**
 * Shows an element marked popover="manual" in the browser's top layer, above every other part of the page; a browser
 * without the popover feature leaves it where it stands.
 */
export function showInTopLayer(element: HTMLElement): void {
    if (!("showPopover" in element) || element.matches(":popover-open")) {
        return;
    }

    element.showPopover();
}

/**
 * Whether a panel or a dialog stands open in the browser's top layer, where only what opens in that layer too comes
 * above it.
 */
export function hasPanelInTopLayer(): boolean {
    const raised = document.querySelectorAll("[data-popover-panel], [data-dialog-overlay]");

    return [...raised].some((panel) => panel.matches(":popover-open"));
}

/**
 * Takes an element out of the browser's top layer.
 */
export function hideFromTopLayer(element: HTMLElement): void {
    if ("hidePopover" in element) {
        element.hidePopover();
    }
}
