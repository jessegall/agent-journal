/**
 * Replaces the open page with one on another site, so the browser's Back does not return to it.
 */
export function replaceWithOtherSite(address: string): void {
    window.location.replace(address);
}
