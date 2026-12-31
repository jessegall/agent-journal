import { shallowRef } from "vue";

/**
 * A page shown over the open page: it stands in a frame of the journal's own address, and the page under it stays as it
 * is. A domain says which of its addresses open this way, in its `overlayPages.ts`.
 */

/** The name of the frame, by which the page in it knows where it stands. */
export const OVERLAY_NAME = "journal-overlay";

/** The header of a visit that asks for the page of its own, not over the open one. */
export const OWN_PAGE_HEADER = "X-Journal-Own-Page";

/** What the page in the frame sends to the page around it. */
export type OverlayWord = { overlay: "close" } | { overlay: "go"; href: string; isOwnPage: boolean };

const declared = import.meta.glob<{ overlayPages: readonly RegExp[] }>(
    [
        "../../../domain/*/resources/js/overlayPages.ts",
        "../../../domain/Core/*/resources/js/overlayPages.ts",
        "../../../vendor/*/*/resources/js/overlayPages.ts",
        "../../../vendor/*/*/domain/*/resources/js/overlayPages.ts",
    ],
    { eager: true },
);

const PATTERNS = Object.values(declared).flatMap((module) => module.overlayPages);

/** The address shown over the open page; none while nothing is. */
export const overlayAddress = shallowRef<string | null>(null);

/** Whether the address opens over the open page. */
export function opensOverPage(href: string): boolean {
    const { pathname, origin } = new URL(href, window.location.origin);

    return origin === window.location.origin && PATTERNS.some((pattern) => pattern.test(pathname));
}

/** Whether this document is the one in the frame. */
export function isOverlayFrame(): boolean {
    return window.name === OVERLAY_NAME && window.parent !== window;
}

/** Sends the word to the page around the frame. */
export function tellAround(word: OverlayWord): void {
    window.parent.postMessage(word, window.location.origin);
}
