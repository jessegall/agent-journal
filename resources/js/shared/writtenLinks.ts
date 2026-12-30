import { router } from "@inertiajs/vue3";
import { isDifferentSite, openInBrowser } from "@shared/externalSite";

/**
 * Opens each link in a written text, such as a message, a document or a comment, that goes to an address of the journal
 * as a page in place, without loading the journal anew. A link the page answers itself comes first.
 */
export function followWrittenLinks(): void {
    document.addEventListener("click", (event) => {
        const url = pressedJournalLink(event);

        if (url === null) return;

        event.preventDefault();
        visitLinked(url);
    });
}

/**
 * The address of the journal a plain press on a link in a text goes to; none for a press that opens a new tab, a download,
 * another site, a place on the open page, or a text that is being written in.
 */
export function pressedJournalLink(event: MouseEvent): URL | null {
    const opensElsewhere = event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey;
    const link = event.target instanceof HTMLElement ? event.target.closest<HTMLAnchorElement>("a[href]") : null;

    if (event.defaultPrevented || opensElsewhere) return null;

    if (link === null || link.isContentEditable) return null;
    if ((link.target !== "" && link.target !== "_self") || link.hasAttribute("download")) return null;

    const url = new URL(link.href, window.location.href);
    const isWebAddress = url.protocol === "http:" || url.protocol === "https:";
    const isOnOpenPage = url.hash !== "" && url.href.split("#")[0] === window.location.href.split("#")[0];

    return !isWebAddress || isDifferentSite(url.href) || isOnOpenPage ? null : url;
}

/** Visits the address; what turns out to be no page of the journal, such as a file, the browser opens itself. */
function visitLinked(url: URL): void {
    router.visit(url, {
        onHttpException: () => {
            openInBrowser(url);

            return false;
        },
    });
}
