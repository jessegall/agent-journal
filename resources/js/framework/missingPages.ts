import type { HttpExceptionResponse, PendingVisit } from "@inertiajs/core";
import { isBackgroundReload } from "@shared/automaticRequests";
import type { RouterHandlers, RouterMiddleware } from "./routerMiddleware";

const NOT_FOUND = 404;

/**
 * Keeps the open page as it is when a background reload of a part of it finds its record deleted, such as a live value
 * reloading while someone else deletes the record; a visit to a missing page still shows that it is missing.
 */
export class MissingReloadMiddleware implements RouterMiddleware {
    private readonly reloads = new Set<string>();
    private readonly navigations = new Set<string>();

    handlers(): RouterHandlers {
        return {
            start: ({ visit }) => this.note(visit),
            finish: ({ visit }) => this.forget(visit),
            httpException: ({ response }) => !this.isMissingReload(response),
        };
    }

    private note(visit: PendingVisit): void {
        if (isBackgroundReload(visit)) this.reloads.add(visit.id);
        else if (visit.method === "get") this.navigations.add(visit.id);
    }

    private forget({ id }: PendingVisit): void {
        this.reloads.delete(id);
        this.navigations.delete(id);
    }

    private isMissingReload({ status }: HttpExceptionResponse): boolean {
        return status === NOT_FOUND && this.reloads.size > 0 && this.navigations.size === 0;
    }
}
