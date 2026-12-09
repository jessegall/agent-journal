import type { VisitOptions } from "@inertiajs/core";

/**
 * What a visit asks for beside the props it names, followed by a colon and the address shown: the server turns it into
 * the destination's properties when it is a child page of the record shown, and sends the page whole otherwise.
 */
export const CHILD_PAGE_PROPERTIES = "__child_page";

/**
 * A read of another address goes partial with the placeholder naming the address shown, so the server can send only
 * the child page's properties, such as another tab of the same agent. A write, a reload of the address shown and a
 * visit that leaves props out go as they were requested. Inertia calls it as its visitOptions default, with the
 * address already normalized and a method pair's method moved into the options.
 */
export function childPageVisit(href: string, options: VisitOptions): VisitOptions {
    const shown = window.location.pathname;
    const destination = new URL(href, window.location.href);
    const isWrite = options.method !== undefined && options.method !== "get";
    const isLeavingOut = options.except !== undefined && options.except.length > 0;
    const isElsewhere = destination.origin !== window.location.origin || destination.pathname === shown;

    if (isWrite || isLeavingOut || isElsewhere) {
        return options;
    }

    const placeholder = `${CHILD_PAGE_PROPERTIES}:${shown}`;

    return { ...options, only: [...(options.only ?? []), placeholder] };
}
