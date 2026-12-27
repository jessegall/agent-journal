import { forgetStored, keepStored, readStored } from "@shared/browserStorage";

const KEY = "journal-links.waiting-invite";

/** Keeps the page someone was inviting from, for this tab, while they set up an address. */
export function rememberInvite(): void {
    keepStored("session", KEY, window.location.pathname);
}

/** The page someone was inviting from; null when nobody was. */
export function waitingInvite(): string | null {
    return readStored("session", KEY);
}

/** Lets go of the page, once they are back on it. */
export function forgetInvite(): void {
    forgetStored("session", KEY);
}
