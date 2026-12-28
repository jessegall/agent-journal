import { http, router } from "@inertiajs/vue3";
import type { HttpRequestConfig, ReloadOptions, VisitOptions } from "@inertiajs/core";
import { reloadProps } from "@shared/partialReloads";

/**
 * Requests that no user made, such as the reload of a live update, carry this header, so the journal does not take
 * them as a sign that the viewer is there.
 */
export const CAUSE_HEADER = "Journal-Request-Cause";

/** What the header says of a request that no user made. */
export const AUTOMATIC = "automatic";

const PARTIAL_DATA_HEADER = "X-Inertia-Partial-Data";

const STALE_NAMES = new Set<string>();

/**
 * Marks each reload Inertia makes for a live update as automatic.
 */
export function markLiveReloadsAutomatic(): void {
    router.on("live", ({ detail }) => noteStaleNames(detail.props));

    http.onRequest(markedIfLive);
}

/**
 * Whether Inertia makes the visit on the clock of a poll.
 */
export function isPoll(options: VisitOptions): boolean {
    return "poll" in options && options.poll === true;
}

/**
 * What each visit gets beside its own options: a poll counts as no sign that the viewer is there.
 */
export function ownVisitOptions(_href: string, options: VisitOptions): VisitOptions {
    if (!isPoll(options)) {
        return {};
    }

    return { headers: { ...options.headers, [CAUSE_HEADER]: AUTOMATIC } };
}

/**
 * Keeps the props a live update made stale until the reload that reads them.
 */
export function noteStaleNames(names: string[]): void {
    names.forEach((name) => STALE_NAMES.add(name));
}

/**
 * Forgets that a live update made the props stale, as they came another way.
 */
export function forgetStaleNames(names: string[]): void {
    names.forEach((name) => STALE_NAMES.delete(name));
}

/**
 * Whether a live update made the prop stale and no reload read it yet.
 */
export function isStaleName(name: string): boolean {
    return STALE_NAMES.has(name);
}

/**
 * Whether the visit is a background reload: one a live update caused, or one made automatically.
 */
export function isBackgroundReload(visit: {
    method: string;
    only: string[];
    headers: Record<string, string>;
}): boolean {
    const isAutomatic = visit.headers[CAUSE_HEADER] === AUTOMATIC;
    const isLive = visit.only.length > 0 && visit.only.every(isStaleName);

    return visit.method === "get" && (isAutomatic || isLive);
}

/**
 * Reloads the props without counting it as the viewer acting.
 */
export function reloadAutomatically(options: ReloadOptions): void {
    reloadProps({ ...options, headers: { ...options.headers, [CAUSE_HEADER]: AUTOMATIC } });
}

/**
 * Opens a page the viewer did not ask for, such as the panel of what an agent just made. It never takes the place of a
 * page the viewer is on the way to.
 */
export function visitAutomatically(href: string, options: VisitOptions = {}): void {
    router.visit(href, { ...options, headers: { ...options.headers, [CAUSE_HEADER]: AUTOMATIC } });
}

/**
 * Whether the journal made the visit by itself.
 */
export function isAutomaticVisit({ headers }: VisitOptions): boolean {
    return headers?.[CAUSE_HEADER] === AUTOMATIC;
}

/**
 * The request, marked automatic when it reads only props that a live update made stale.
 */
export function markedIfLive(config: HttpRequestConfig): HttpRequestConfig {
    const requested = requestedNames(config);
    const isLive = requested.length > 0 && requested.every((name) => STALE_NAMES.has(name));

    if (!isLive) {
        return config;
    }

    requested.forEach((name) => STALE_NAMES.delete(name));

    return { ...config, headers: { ...config.headers, [CAUSE_HEADER]: AUTOMATIC } };
}

/**
 * The props a partial reload asks for; none for any other request.
 */
export function requestedNames(config: HttpRequestConfig): string[] {
    const names = String(config.headers?.[PARTIAL_DATA_HEADER] ?? "");

    return names.split(",").filter(Boolean);
}
