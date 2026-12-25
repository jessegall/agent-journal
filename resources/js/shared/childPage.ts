import type { PendingVisit } from "@inertiajs/core";

/**
 * The name a visit to another page asks for in place of its props: the server fills in what that page adds.
 */
export const CHILD_PAGE = "__child_page__";

/** What a visit reads of a page. */
export type VisitSelection = Pick<PendingVisit, "method" | "only" | "except" | "reset">;

/**
 * Whether the visit names props of the page itself, beside the one name that has the server choose them.
 */
export function namesProps({ only, except, reset }: VisitSelection, chosenByServer: string): boolean {
    return only.some((name) => name !== chosenByServer) || except.length > 0 || reset.length > 0;
}

/**
 * Whether the visit opens a page, whole or as what it adds to the page shown, in place of reading a part of one again.
 */
export function opensPage(visit: VisitSelection): boolean {
    return visit.method === "get" && !namesProps(visit, CHILD_PAGE);
}
