import { router } from "@inertiajs/vue3";
import type { ActiveVisit, HttpExceptionResponse } from "@inertiajs/core";
import { isBackgroundReload } from "@shared/automaticRequests";
import type { RouterHandlers, RouterMiddleware } from "./routerMiddleware";

/**
 * The status the journal answers with while an update holds new work.
 */
const UNAVAILABLE = 503;

/**
 * How long a page waits before it sends a request the update held again, in milliseconds.
 */
const RETRY_MILLISECONDS = 1000;

/**
 * How many times in a row a request is sent again before the page shows that the journal does not answer.
 */
const RETRY_LIMIT = 60;

/**
 * Waits out the moment an update holds new work: a request the journal answered with 503 is sent again each second,
 * with no pop-up, until it answers or a minute has passed; a background reload is left for the next one. A request with a
 * password or a key comes back without a Retry-After and is never sent again.
 */
export class MaintenanceWaitMiddleware implements RouterMiddleware {
    private isHeld = false;
    private retries = 0;

    handlers(): RouterHandlers {
        return {
            httpException: ({ response }) => this.noteResponse(response),
            finish: ({ visit }) => this.followUp(visit),
        };
    }

    private noteResponse({ status, headers }: HttpExceptionResponse): boolean {
        this.isHeld = status === UNAVAILABLE && "retry-after" in headers && this.retries < RETRY_LIMIT;

        return !this.isHeld;
    }

    private followUp(visit: ActiveVisit): void {
        if (!this.isHeld) {
            this.retries = 0;

            return;
        }

        this.isHeld = false;

        if (isBackgroundReload(visit)) return;

        this.retries += 1;
        window.setTimeout(() => this.sendAgain(visit), RETRY_MILLISECONDS);
    }

    private sendAgain(visit: ActiveVisit): void {
        router.visit(visit.url, {
            method: visit.method,
            data: visit.data,
            only: visit.only,
            except: visit.except,
            headers: visit.headers,
            preserveScroll: visit.preserveScroll,
            preserveState: visit.preserveState,
            replace: visit.replace,
        });
    }
}
