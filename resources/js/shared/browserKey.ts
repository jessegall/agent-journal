/** A key unlike any other made in this browser; also on a page without https, where the browser makes no UUID. */
export function newBrowserKey(): string {
    return `${Date.now().toString(36)}-${Math.random().toString(36).slice(2)}`;
}
