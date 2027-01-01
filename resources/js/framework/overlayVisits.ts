import { router } from "@inertiajs/vue3";
import { hrefToUrl, isUrlMethodPair } from "@inertiajs/core";
import { isOverlayFrame, opensOverPage, overlayAddress, OWN_PAGE_HEADER, tellAround } from "@shared/overlay";
import {
    addressOfCall,
    shownAddress,
    type NextVisit,
    type RouterCall,
    type RouterMiddleware,
} from "./routerMiddleware";

/**
 * Sends a visit of a page that opens over the open page into the frame instead. In the frame, such pages replace each
 * other, so Back closes the frame, and a visit that leads elsewhere is the page around's to make.
 */
export class OverlayMiddleware implements RouterMiddleware {
    visit(call: RouterCall, next: NextVisit): void {
        if (!isRead(call)) return next(call);

        const address = addressOfCall(call);

        // A read of the page shown, such as a reload, stays what it is.
        if (address === shownAddress()) return next(call);

        const isOwnPage = call.options.headers?.[OWN_PAGE_HEADER] !== undefined;

        if (isOverlayFrame()) return inFrame(call, next, address, isOwnPage);

        if (isOwnPage || !opensOverPage(address) || opensOverPage(shownAddress())) return next(call);

        overlayAddress.value = address;
    }
}

/** Keeps the frame on the pages it may show, and sends any other address to the page around it. */
function inFrame(call: RouterCall, next: NextVisit, address: string, isOwnPage: boolean): void {
    if (!isOwnPage && opensOverPage(address)) {
        return next({ href: call.href, options: { ...call.options, replace: true } });
    }

    tellAround({ overlay: "go", href: address, isOwnPage });
}

/** Closes the frame once it arrives, not by a press, at a page it may not show, such as after a delete. */
export function closeWhenLedAway(): () => void {
    return router.on("navigate", ({ detail }) => {
        if (!opensOverPage(detail.page.url)) tellAround({ overlay: "close" });
    });
}

function isRead({ href, options }: RouterCall): boolean {
    const method = options.method ?? (isUrlMethodPair(href) ? href.method : "get");

    return method === "get" && hrefToUrl(isUrlMethodPair(href) ? href.url : href).origin === window.location.origin;
}
