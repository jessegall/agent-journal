/**
 * Whether an address leads off the journal: a full address on another origin. The journal's own pages, whether the
 * server sends them as paths or as full addresses, and route objects stay inside the app.
 */
export function isDifferentSite(href: string | object | undefined): boolean {
    if (typeof href !== "string") return false;

    const address = new URL(href, window.location.origin);

    return address.origin !== window.location.origin;
}

/**
 * Replaces the open page with one on another site, so the browser's Back does not return to it.
 */
export function replaceWithOtherSite(address: string): void {
    window.location.replace(address);
}
