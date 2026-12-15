import { http, router } from "@inertiajs/vue3";
import type { HttpRequestConfig, ReloadOptions } from "@inertiajs/core";

/**
 * Requests that no user made, such as the reload of a live update, carry this header, so the journal does not take
 * them as a sign that the viewer is there.
 */
export const CAUSE_HEADER = "Journal-Request-Cause";

const AUTOMATIC = "automatic";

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
 * Keeps the props a live update made stale until the reload that reads them.
 */
export function noteStaleNames(names: string[]): void {
    names.forEach((name) => STALE_NAMES.add(name));
}

/**
 * Reloads the props without counting it as the viewer acting.
 */
export function reloadAutomatically(options: ReloadOptions): void {
    router.reload({ preserveErrors: true, ...options, headers: { ...options.headers, [CAUSE_HEADER]: AUTOMATIC } });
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
function requestedNames(config: HttpRequestConfig): string[] {
    const names = String(config.headers?.[PARTIAL_DATA_HEADER] ?? "");

    return names.split(",").filter(Boolean);
}
