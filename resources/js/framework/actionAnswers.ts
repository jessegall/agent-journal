import { usePage } from "@inertiajs/vue3";
import { isUrlMethodPair } from "@inertiajs/core";
import type { Page, VisitOptions } from "@inertiajs/core";
import { ACTION_HEADER, asksForChanges, CHANGES, newActionId } from "@shared/actionChanges";
import { dropUnkept, keepShown, SHOWN_PAGE_HEADER } from "./childPage";
import { shownAddress } from "./routerMiddleware";
import type { NextVisit, RouterCall, RouterMiddleware } from "./routerMiddleware";

/**
 * Follows the actions of this tab, so what a live update says of one is not read a second time.
 */
export interface ActionFollower {
    /** Notes that the action is on its way. */
    begin(id: string): void;

    /** Notes that the answer came, and whether it holds what the action changed of the page. */
    end(id: string, holdsChanges: boolean): void;
}

/**
 * Has an action that names no props of its own bring back what it changed, in place of the whole page. The server knows
 * what that is. Without a live connection the page comes whole, as nothing else keeps the rest of it up to date.
 */
export class ActionAnswerMiddleware implements RouterMiddleware {
    constructor(
        private readonly isLive: () => boolean,
        private readonly follower: ActionFollower,
    ) {}

    visit(call: RouterCall, next: NextVisit): void {
        const { href, options } = call;

        if (!this.isLive() || !asksForChanges(partsOf(call))) return next(call);

        const id = newActionId();
        const shown = shownAddress();
        let holdsChanges = false;

        const follow: Partial<VisitOptions> = {
            onBeforeUpdate: (page) => {
                holdsChanges = takeAnswer(page, shown);

                options.onBeforeUpdate?.(page);
            },
            onFinish: (visit) => {
                this.follower.end(id, holdsChanges);

                options.onFinish?.(visit);
            },
        };

        const headers = { ...options.headers, [SHOWN_PAGE_HEADER]: shown, [ACTION_HEADER]: id };

        this.follower.begin(id);

        next({ href, options: { ...options, ...follow, only: [CHANGES], headers } });
    }
}

/**
 * Makes the answer the page to show, and gives whether it holds what the action changed of the page shown.
 */
function takeAnswer(page: Page, shown: string): boolean {
    if (page.component !== usePage().component) return false;

    // The viewer went to another page of the same sort meanwhile, which the answer says nothing of.
    if (shownAddress() !== shown) {
        keepShown(page);

        return false;
    }

    if (page.props.childPage !== undefined) {
        dropUnkept(page);

        return false;
    }

    // An open dialog reads itself again when the page comes without it, as the action may have changed what it shows.
    delete page.props.dialog;

    return true;
}

function partsOf({ href, options }: RouterCall) {
    const { method = "get", only = [], except = [], reset = [] } = options;

    return { method: isUrlMethodPair(href) ? href.method : method, only, except, reset };
}
