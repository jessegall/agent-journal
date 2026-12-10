import type { AccountSummaryData, AccountUsageWindowData, SignInMethod } from "@generated/types/accounts";
import type { StateTone } from "@components/feedback/StateBadge.vue";

const WEEK_MINUTES = 10080;
const SESSION_MINUTES = 300;

/**
 * How an account reads on the Accounts page: its kind, its sign-in state, its usage windows and when they reset.
 */
export function accountTypeOf(method: SignInMethod, driverLabel: string): string {
    const words: Record<SignInMethod, string> = {
        oauth: `${driverLabel} subscription`,
        api_key: `${driverLabel} API key`,
        provider_token: `${driverLabel} setup token`,
        terminal: `${driverLabel} on a host machine`,
    };

    return words[method];
}

export type AccountState = Pick<AccountSummaryData, "status" | "expiresAt">;

export function hasExpired(account: Pick<AccountSummaryData, "expiresAt">): boolean {
    return account.expiresAt !== null && Date.parse(account.expiresAt) < Date.now();
}

export function stateWordOf(account: AccountState): string {
    if (account.status === "authenticated") return "Signed in";
    if (account.status === "unauthenticated") return hasExpired(account) ? "Expired" : "Not signed in";

    return account.status === "removing" ? "Removing" : "Removed";
}

export function stateToneOf(account: AccountState): StateTone {
    if (account.status === "authenticated") return "good";

    return account.status === "unauthenticated" ? "waiting" : "quiet";
}

export function dayOf(moment: string): string {
    return new Date(moment).toLocaleDateString("en-GB", { day: "numeric", month: "short", year: "numeric" });
}

export function windowLabelOf(window: AccountUsageWindowData): string {
    if (window.slot === "seven_day" || window.windowMinutes === WEEK_MINUTES) return "This week";
    if (window.slot === "five_hour" || window.windowMinutes === SESSION_MINUTES)
        return "This session, the last 5 hours";
    const words = window.slot.replace(/_/g, " ");

    return words.charAt(0).toUpperCase() + words.slice(1);
}

/**
 * When a window resets, counted from now in the largest whole unit: minutes under an hour, hours under two days, days
 * after that.
 */
export function resetTimeOf(resetsAt: string): string {
    const minutes = Math.max(1, Math.ceil((Date.parse(resetsAt) - Date.now()) / 60000));

    if (minutes < 60) return `in ${minutes} min`;
    if (minutes < 2880) return `in ${Math.floor(minutes / 60)} h`;

    return `in ${Math.floor(minutes / 1440)} days`;
}

export function measuredWindowsOf(account: AccountSummaryData): AccountUsageWindowData[] {
    return (account.usage?.windows ?? []).filter((window) => window.usedPercent !== null);
}
