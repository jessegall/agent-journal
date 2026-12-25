import { showToast } from "@shared/toasts";
import { translate } from "@shared/translate";
import type { NextVisit, RouterCall, RouterMiddleware } from "./routerMiddleware";

/**
 * Tells the user that a press did not reach the journal, in place of a button that seems to do nothing. A page that
 * handles this itself, such as one that puts back what was typed, stays as it is; so does a visit that only reads.
 */
export class FailedPressMiddleware implements RouterMiddleware {
    visit({ href, options }: RouterCall, next: NextVisit): void {
        const method = typeof href === "object" && "method" in href ? href.method : (options.method ?? "get");

        if (method === "get" || options.onNetworkError) {
            next({ href, options });

            return;
        }

        const onNetworkError = (): void =>
            showToast(translate("core.frontend.framework.failed_presses.not_reached"), "danger");

        next({ href, options: { ...options, onNetworkError } });
    }
}
