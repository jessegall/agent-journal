import { router } from "@inertiajs/vue3";
import type { RequestPayload } from "@inertiajs/core";

/**
 * Which side the next page of the setup frame slides in from: the right going forward, the left after a Back. A Back
 * visit sends SLIDE_BACK_HEADER, the server flashes SLIDE_BACK_FLASH for it, and the page reads the side from its flash.
 */
export const SLIDE_BACK_FLASH = { setupSlide: "back" } as const;

export const SLIDE_BACK_HEADER = "X-Setup-Slide";

/** Visits a setup page by its Back; the page it opens slides in from the left. */
export function visitBack(url: string, data: RequestPayload = {}, method: "get" | "post" = "get"): void {
    router.visit(url, { method, data, headers: { [SLIDE_BACK_HEADER]: SLIDE_BACK_FLASH.setupSlide } });
}

/** The transition name of the frame a page with this flash opens. */
export function slideDirectionOf(flash: Record<string, unknown>): "slide-forward" | "slide-back" {
    return flash.setupSlide === SLIDE_BACK_FLASH.setupSlide ? "slide-back" : "slide-forward";
}
