import type { VisitOptions } from "@inertiajs/core";
import type { VisitTarget } from "@/framework/inertiaMiddleware";

/**
 * What a visit asks for beside the props it names, followed by a colon and the address shown: the server turns it into
 * the destination's properties when it is a child page of the record shown, and sends the page whole otherwise.
 */
export const CHILD_PAGE_PROPERTIES = "__child_page";

/**
 * A read of another address goes partial with the placeholder naming the address shown, so the server can send only
 * the child page's properties, such as another tab of the same agent. A write, a reload of the address shown and a
 * visit that leaves props out go as they were requested.
 */
export function childPageVisit(target: VisitTarget, options: VisitOptions): VisitOptions {
    const shown = window.location.pathname;
    const destination = addressOf(target);
    const isWrite = options.method !== undefined && options.method !== "get";
    const isLeavingOut = options.except !== undefined && options.except.length > 0;
    const isElsewhere = destination.origin !== window.location.origin || destination.pathname === shown;

    if (isWrite || isLeavingOut || isElsewhere) {
        return options;
    }

    const placeholder = `${CHILD_PAGE_PROPERTIES}:${shown}`;

    return { ...options, only: [...(options.only ?? []), placeholder] };
}

function addressOf(target: VisitTarget): URL {
    const address = typeof target === "object" && "url" in target ? target.url : target;

    return new URL(address.toString(), window.location.href);
}
