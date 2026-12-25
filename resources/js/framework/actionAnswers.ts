import { usePage } from "@inertiajs/vue3";
import { isUrlMethodPair } from "@inertiajs/core";
import type { Page, VisitOptions } from "@inertiajs/core";
import { toRaw } from "vue";
import { ACTION_HEADER, asksForChanges, CHANGES, newActionId } from "@shared/actionChanges";
import { reloadAutomatically } from "@shared/automaticRequests";
import type { ChildPageData } from "@generated/types/core";
import { keepShown, type PageTaker, SHOWN_PAGE_HEADER } from "./childPage";
import { shownAddress } from "./routerMiddleware";
import type { NextVisit, RouterCall, RouterMiddleware } from "./routerMiddleware";

/**
 * Follows the actions of this tab, so what a live update says of one is not read a second time.
 */
export interface ActionFollower {
    /** Notes that the action is on its way. */
    begin(id: string): void;

    /** Notes that the action ended, with the names of the live props its answer brought: none for one that brought none. */
    end(id: string, brought: string[]): void;
}

/** The live props an answer brought, and those of the page before that are to be read again, by their names. */
type Answer = { brought: string[]; old: string[] };

const NOTHING: Answer = { brought: [], old: [] };

/**
 * Has an action that names no props of its own bring back what it changed, in place of the whole page. The server knows
 * what that is. Without a live connection the page comes whole, as nothing else keeps the rest of it up to date. An action
 * that does name props is only followed.
 */
export class ActionAnswerMiddleware implements RouterMiddleware {
    constructor(
        private readonly isLive: () => boolean,
        private readonly follower: ActionFollower,
        private readonly pages: PageTaker,
    ) {}

    visit(call: RouterCall, next: NextVisit): void {
        const { href, options } = call;
        const parts = partsOf(call);

        if (!this.isLive() || parts.method === "get") return next(call);

        const id = newActionId();
        const shown = shownAddress();
        const asks = asksForChanges(parts);
        let answer = NOTHING;

        const follow: Partial<VisitOptions> = {
            onBeforeUpdate: (page) => {
                answer = asks ? this.takeAnswer(page, shown) : { brought: broughtNames(page), old: [] };

                options.onBeforeUpdate?.(page);
            },
            onSuccess: (page) => {
                if (answer.old.length > 0) reloadAutomatically({ only: answer.old });

                return options.onSuccess?.(page);
            },
            onFinish: (visit) => {
                this.follower.end(id, answer.brought);

                options.onFinish?.(visit);
            },
        };

        const headers = { ...options.headers, [SHOWN_PAGE_HEADER]: shown, [ACTION_HEADER]: id };

        this.follower.begin(id);

        next({ href, options: { ...options, ...follow, ...(asks ? { only: [CHANGES] } : {}), headers } });
    }

    /**
     * Makes the answer the page to show, and gives what it says of the live props.
     */
    private takeAnswer(page: Page, shown: string): Answer {
        if (page.component !== usePage().component) return NOTHING;

        // The viewer went to another page of the same sort meanwhile, which the answer says nothing of.
        if (shownAddress() !== shown) {
            keepShown(page);

            return NOTHING;
        }

        const brought = broughtNames(page);
        const childPage = page.props.childPage as ChildPageData | undefined;

        if (childPage !== undefined) return { brought, old: this.pages.takePage(page, childPage) };

        // An open dialog reads itself again when the page comes without it, as the action may have changed what it shows.
        delete page.props.dialog;

        return { brought, old: [] };
    }
}

/**
 * The names of the live props the answer brought: Inertia kept the listeners of all others from the page shown.
 */
function broughtNames(page: Page): string[] {
    if (page.component !== usePage().component) return [];

    const shown = toRaw(usePage().liveProps) ?? {};
    const live = toRaw(page.liveProps) ?? {};

    return Object.keys(live).filter((name) => toRaw(live[name]) !== toRaw(shown[name]));
}

function partsOf({ href, options }: RouterCall) {
    const { method = "get", only = [], except = [], reset = [] } = options;

    return { method: isUrlMethodPair(href) ? href.method : method, only, except, reset };
}
