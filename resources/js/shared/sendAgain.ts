import { journalEcho } from "@shared/echo";

/** The pause before each time a request that failed is sent again by itself, in milliseconds. */
export const SEND_AGAIN_PAUSES = [1000, 3000, 8000, 20000, 45000];

const REQUEST_TIMEOUT = 408;
const TOO_MANY_REQUESTS = 429;
const SERVER_FAULT = 500;

/** What answers while the journal is being updated or cannot be reached. */
const AWAY_STATUSES = [502, 503, 504];

/** Whether a failure passes by itself, with no status for no answer at all; any other answer is a refusal. */
export function passesByItself(status: number | null): boolean {
    return status === null || status === REQUEST_TIMEOUT || status === TOO_MANY_REQUESTS || status >= SERVER_FAULT;
}

/** Whether the failure shows that the journal or the network was away, whatever was sent. */
export function wasAway(status: number | null): boolean {
    return status === null ? !window.navigator.onLine : AWAY_STATUSES.includes(status);
}

/** Sends once, after the pause of this attempt or as soon as the network or the live connection is back. */
export function sendAfterPause(attempt: number, send: () => void): void {
    const timer = window.setTimeout(goOn, SEND_AGAIN_PAUSES[attempt]);
    const stopFollowing = journalEcho().connector.onConnectionChange((status) => {
        if (status === "connected") goOn();
    });
    let isSent = false;

    window.addEventListener("online", goOn);

    function goOn(): void {
        if (isSent) return;

        isSent = true;
        window.clearTimeout(timer);
        window.removeEventListener("online", goOn);
        stopFollowing();
        send();
    }
}
