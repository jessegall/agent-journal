/**
 * Which side the next page of the setup frame slides in from: the right going forward, the left after a Back. A Back
 * visit carries SLIDE_BACK_FLASH as its one-time flash, so the page it opens reads the side from its own flash.
 */
export const SLIDE_BACK_FLASH = { setupSlide: "back" } as const;

/** The transition name of the frame a page with this flash opens. */
export function slideDirectionOf(flash: Record<string, unknown>): "slide-forward" | "slide-back" {
    return flash.setupSlide === SLIDE_BACK_FLASH.setupSlide ? "slide-back" : "slide-forward";
}
