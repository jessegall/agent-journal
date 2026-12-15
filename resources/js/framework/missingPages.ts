import { router } from "@inertiajs/vue3";
import { isBackgroundReload } from "@shared/automaticRequests";

const NOT_FOUND = 404;

/**
 * Keeps the open page as it is when a background reload of a part of it finds its record deleted, such as a live value
 * reloading while someone else deletes the record; a visit to a missing page still shows that it is missing.
 */
export function ignoreMissingReloads(): void {
    const reloads = new Set<string>();
    const navigations = new Set<string>();

    router.on("start", ({ detail: { visit } }) => {
        if (isBackgroundReload(visit)) reloads.add(visit.id);
        else if (visit.method === "get") navigations.add(visit.id);
    });

    router.on("finish", ({ detail: { visit } }) => {
        reloads.delete(visit.id);
        navigations.delete(visit.id);
    });

    router.on("httpException", ({ detail: { response } }) => {
        const isMissingReload = response.status === NOT_FOUND && reloads.size > 0 && navigations.size === 0;

        return !isMissingReload;
    });
}
