import { hrefToUrl, isUrlMethodPair } from "@inertiajs/core";
import { askToClose, isExampleOpen, mayLeaveExample } from "@shared/examplePage";
import type { NextVisit, RouterCall, RouterMiddleware } from "./routerMiddleware";

/**
 * Stops every visit that would change something while the page shows its example, whichever page or extension makes it.
 */
export class ExampleHoldMiddleware implements RouterMiddleware {
    visit(call: RouterCall, next: NextVisit): void {
        const { href, options } = call;
        const method = isUrlMethodPair(href) ? href.method : (options.method ?? "get");
        const address = hrefToUrl(isUrlMethodPair(href) ? href.url : href).href;

        if (!isExampleOpen() || mayLeaveExample(method, address)) return next(call);

        askToClose();
        options.onCancel?.();
        options.onFinish?.({ ...options, completed: false, cancelled: true } as never);
    }
}
