import type { ActionMethod } from "@shared/CoreTypes";
import type { RequestPayload, VisitOptions } from "@inertiajs/core";
import { router } from "@inertiajs/vue3";
import type { RouteDefinition } from "@/wayfinder";

/**
 * The methods a page action changes something with.
 */
export type PageActionMethod = "post" | "put" | "patch" | "delete";

/**
 * The generated route a page action sends to.
 */
export type PageActionRoute = RouteDefinition<PageActionMethod>;

/**
 * What a page action may add to its visit: the props it changes, which reload alone (none reads the whole page
 * again), and its own hooks.
 */
export type PageActionOptions = Omit<VisitOptions, "method" | "data" | "preserveScroll" | "preserveState" | "only"> & {
    only: string[];
};

/**
 * Sends a change from a page and stays on it: the controller answers with a redirect back and its flash (a notice the
 * shell's toast region shows, or the id of what it made), Inertia maps a refusal to the page's errors, and only the
 * props named reload, with the scroll and the open state kept.
 */
export function sendPageAction(
    route: PageActionRoute,
    data: RequestPayload,
    options: PageActionOptions,
): void {

    router.visit(route.url, {
        ...options,
        method: route.method,
        data,
        preserveScroll: true,
        preserveState: true,
    });
}

/** The method Inertia sends for each method a registered action answers. */
const INERTIA_METHODS: Record<ActionMethod, "get" | "post" | "patch" | "delete"> = {
    GET: "get",
    POST: "post",
    PATCH: "patch",
    DELETE: "delete",
};

/**
 * The method Inertia sends for a registered action's method.
 */
export function inertiaMethodOf(method: ActionMethod): "get" | "post" | "patch" | "delete" {
    return INERTIA_METHODS[method];
}
