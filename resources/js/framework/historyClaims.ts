/**
 * Draws the page of an address the browser went back or forward to; false leaves it to Inertia.
 */
export type HistoryClaim = (url: URL) => boolean;

/**
 * Lets the open page answer the browser's back and forward button itself, such as a page whose panel alone changes,
 * where Inertia would draw the whole page anew as it once was.
 */
class HistoryClaimRegistry {
    private readonly claims = new Set<HistoryClaim>();

    /**
     * Hears of each step through the history; called before Inertia starts, as the browser tells its listeners in turn.
     */
    watchHistory(): void {
        window.addEventListener("popstate", (event) => this.offer(event));
    }

    /**
     * Asks the claim about each step from now on, and returns the way to stop.
     */
    add(claim: HistoryClaim): () => void {
        this.claims.add(claim);

        return () => this.claims.delete(claim);
    }

    private offer(event: PopStateEvent): void {
        const url = new URL(window.location.href);
        const isTaken = [...this.claims].some((claim) => claim(url));

        if (isTaken) event.stopImmediatePropagation();
    }
}

export const historyClaimRegistry = new HistoryClaimRegistry();
