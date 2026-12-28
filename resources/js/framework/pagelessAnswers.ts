import type { HttpExceptionResponse, PendingVisit } from "@inertiajs/core";
import { isBackgroundReload } from "@shared/automaticRequests";
import { showToast } from "@shared/toasts";
import { translate } from "@shared/translate";
import type { RouterHandlers, RouterMiddleware } from "./routerMiddleware";

/**
 * The status the journal answers with while an update holds new work.
 */
const UNAVAILABLE = 503;

/**
 * Keeps the open page when an answer holds no page to show, such as an empty one of a proxy, which Inertia would draw as
 * a white window over it. The user reads that it could not be opened, unless only a background reload asked.
 */
export class PagelessAnswerMiddleware implements RouterMiddleware {
    private readonly presses = new Set<string>();

    handlers(): RouterHandlers {
        return {
            start: ({ visit }) => this.note(visit),
            finish: ({ visit }) => void this.presses.delete(visit.id),
            httpException: ({ response }) => this.showsAnswer(response),
        };
    }

    private note(visit: PendingVisit): void {
        if (!isBackgroundReload(visit)) this.presses.add(visit.id);
    }

    private showsAnswer(response: HttpExceptionResponse): boolean {
        if (holdsPage(response)) return true;

        if (this.presses.size > 0 && !isSentAgain(response)) {
            showToast(translate("core.frontend.framework.pageless_answers.not_opened"), "danger");
        }

        return false;
    }
}

function holdsPage({ data, headers }: HttpExceptionResponse): boolean {
    if ("x-inertia" in headers) return true;

    const isHtml = String(headers["content-type"] ?? "").includes("text/html");

    return isHtml && String(data ?? "").trim() !== "";
}

function isSentAgain({ status, headers }: HttpExceptionResponse): boolean {
    return status === UNAVAILABLE && "retry-after" in headers;
}
