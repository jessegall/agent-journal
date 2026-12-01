import type { AccountStatus } from "@generated/types/accounts";

/**
 * How an account's state looks; keyed by the server's enum values, never by a translated label.
 */
export const accountStateLook: Record<
    AccountStatus,
    { label: string; tone: "good" | "warn" | "danger" | "busy" | "quiet" }
> = {
    authenticated: { label: "Signed in", tone: "good" },
    unauthenticated: { label: "Needs sign-in", tone: "warn" },
    removing: { label: "Removing", tone: "busy" },
    removed: { label: "Removed", tone: "quiet" },
};

/**
 * The words on the button that brings back an account that must sign in again: a key is replaced, a sign-in redone.
 */
export function signInAgainLabel(account: { signIn: { method: string } }): string {
    return account.signIn.method === "api_key" ? "Replace key" : "Sign in again";
}
