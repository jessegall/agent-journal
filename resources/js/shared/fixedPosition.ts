/** The gap between an anchor and the panel it opens, and the least room kept to the window's edge. */
export const ANCHOR_GAP = 4;
export const WINDOW_EDGE = 6;

/**
 * Where a panel fixed to the window opens beside its anchor: below it, or above it when the room below is too short,
 * its left or right edge in line with the anchor's, and kept inside the window.
 */
export function positionNearAnchor(
    box: DOMRect,
    width: number,
    height: number,
    align: "left" | "right",
): { left: number; top: number } {
    const left = align === "right" ? box.right - width : box.left;
    const below = box.bottom + ANCHOR_GAP;
    const top = below + height > window.innerHeight - WINDOW_EDGE ? box.top - height - ANCHOR_GAP : below;

    return {
        left: Math.max(WINDOW_EDGE, Math.min(left, window.innerWidth - width - WINDOW_EDGE)),
        top: Math.max(WINDOW_EDGE, Math.min(top, window.innerHeight - height - WINDOW_EDGE)),
    };
}
