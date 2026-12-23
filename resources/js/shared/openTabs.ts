import { keepStoredJson, readStoredJson } from "@shared/browserStorage";

const STORAGE_KEY = "open-card-tab";

/** The card open as a tab of a page, by the address of that page. */
type OpenTab = { pageHref: string; key: string };

/**
 * Keeps for this browser tab which card a page has open as a tab, so reading the page anew brings it back; none forgets it.
 */
export function keepOpenTab(pageHref: string, key: string | undefined): void {
    keepStoredJson("session", STORAGE_KEY, key === undefined ? null : { pageHref, key });
}

/**
 * The key of the card kept for the page.
 */
export function takeOpenTab(pageHref: string): string | undefined {
    const kept = readStoredJson("session", STORAGE_KEY, (decoded) => decoded as OpenTab | null);

    return kept?.pageHref === pageHref ? kept.key : undefined;
}
