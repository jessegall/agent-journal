import type { PendingVisit } from "@inertiajs/core";

/**
 * The name a visit to another page asks for in place of its props: the server fills in what that page adds.
 */
export const CHILD_PAGE = "__child_page__";

/**
 * Whether the visit opens a page, whole or as what it adds to the page shown, in place of reading a part of one again.
 */
export function opensPage(visit: Pick<PendingVisit, "method" | "only" | "except" | "reset">): boolean {
    const isPartial =
        visit.only.some((name) => name !== CHILD_PAGE) || visit.except.length > 0 || visit.reset.length > 0;

    return visit.method === "get" && !isPartial;
}
