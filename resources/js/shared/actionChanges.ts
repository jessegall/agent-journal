import type { PendingVisit } from "@inertiajs/core";

/**
 * The name an action asks for in place of the props of the page: the server fills in what the action changed.
 */
export const CHANGES = "__changes__";

/**
 * The header with the id of the action, by which the server knows what it changed and says so in its live updates.
 */
export const ACTION_HEADER = "Journal-Action";

/**
 * Whether the visit saves something and leaves it to the server which props come back.
 */
export function asksForChanges(visit: Pick<PendingVisit, "method" | "only" | "except" | "reset">): boolean {
    const namesProps = visit.only.some((name) => name !== CHANGES) || visit.except.length > 0 || visit.reset.length > 0;

    return visit.method !== "get" && !namesProps;
}

/**
 * The id of a next action, unlike that of any other in this browser.
 */
export function newActionId(): string {
    return `${Date.now().toString(36)}-${Math.random().toString(36).slice(2)}`;
}
