import type { HttpExceptionResponse, PendingVisit } from "@inertiajs/core";
import { isBackgroundReload, visitAutomatically } from "@shared/automaticRequests";
import { showToast } from "@shared/toasts";
import type { RouterHandlers, RouterMiddleware } from "./routerMiddleware";

const NOT_FOUND = 404;

/** The header that names the page above the open one, whose record is gone. */
const PAGE_ABOVE_HEADER = "journal-page-above";

/**
 * Leaves the open page for the one above it when a reload of a part of it finds its record deleted, such as the panel of
 * a document for its chat. Something typed there is kept: the page then stays, and says that the record is gone. A
 * background reload that finds no page above, or that runs beside an action such as Delete, which opens a page itself,
 * keeps the page as it is. A visit to a missing page shows that it is missing.
 */
export class MissingReloadMiddleware implements RouterMiddleware {
    private readonly reloads = new Set<string>();
    private readonly navigations = new Set<string>();
    private readonly actions = new Set<string>();

    constructor(private readonly holdsUnsaved: () => boolean) {}

    handlers(): RouterHandlers {
        return {
            start: ({ visit }) => this.note(visit),
            finish: ({ visit }) => this.forget(visit),
            httpException: ({ response }) => this.showsException(response),
        };
    }

    private note(visit: PendingVisit): void {
        if (isBackgroundReload(visit)) this.reloads.add(visit.id);
        else if (visit.method === "get") this.navigations.add(visit.id);
        else this.actions.add(visit.id);
    }

    private forget({ id }: PendingVisit): void {
        this.reloads.delete(id);
        this.navigations.delete(id);
        this.actions.delete(id);
    }

    private showsException(response: HttpExceptionResponse): boolean {
        if (!this.isMissingReload(response)) return true;

        const above = response.headers?.[PAGE_ABOVE_HEADER];

        if (above && this.actions.size === 0) this.leave(String(above), response);

        return false;
    }

    private isMissingReload({ status }: HttpExceptionResponse): boolean {
        return status === NOT_FOUND && this.reloads.size > 0 && this.navigations.size === 0;
    }

    private leave(above: string, { data }: HttpExceptionResponse): void {
        if (this.holdsUnsaved()) {
            showToast(messageOf(data), "info");

            return;
        }

        visitAutomatically(above, { replace: true, preserveState: true, preserveScroll: true });
    }
}

/** What the missing page says, such as that the document is gone. */
function messageOf(data: HttpExceptionResponse["data"]): string {
    const { props } = data as { props: { text: string } };

    return props.text;
}
