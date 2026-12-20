import type { PendingVisit } from "@inertiajs/core";
import { openDialogHeaders } from "@shared/useDialog";
import type { RouterHandlers, RouterMiddleware } from "./routerMiddleware";

/**
 * Names the open dialog and its record on every reload that reads it, also one that an event started.
 */
export class OpenDialogMiddleware implements RouterMiddleware {
    handlers(): RouterHandlers {
        return { before: ({ visit }) => this.nameDialog(visit) };
    }

    private nameDialog(visit: PendingVisit): void {
        if (!visit.only.some((name) => name.split(".")[0] === "dialog")) return;

        visit.headers = { ...visit.headers, ...openDialogHeaders() };
    }
}
