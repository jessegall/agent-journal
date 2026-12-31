import { router, usePage } from "@inertiajs/vue3";
import { isUrlMethodPair } from "@inertiajs/core";
import type { Page, VisitOptions } from "@inertiajs/core";
import { reloadAutomatically } from "@shared/automaticRequests";
import { CHILD_PAGE, opensPage } from "@shared/childPage";
import { isExampleAddress } from "@shared/examplePage";
import { belongsToTab } from "@shared/tabProps";
import type { ChildPageData } from "@generated/types/core";
import { toRaw } from "vue";
import { addressOfCall, shownAddress } from "./routerMiddleware";
import type { NextVisit, RouterCall, RouterHandlers, RouterMiddleware } from "./routerMiddleware";

/**
 * The header that names the address the browser shows.
 */
export const SHOWN_PAGE_HEADER = "Journal-Shown-Page";

/**
 * Opens another page as a partial reload that asks for what the page adds to the one shown: Inertia merges the answer into
 * the page shown, and what only that page had is dropped just before the new one shows.
 */
export class ChildPageMiddleware implements RouterMiddleware {
    /**
     * The props each reload under way reads, by the id of its visit.
     */
    private readonly readNames = new Map<string, string[]>();

    constructor(
        private readonly isLive: () => boolean,
        private readonly takeUnread: () => string[] = () => [],
    ) {}

    visit(call: RouterCall, next: NextVisit): void {
        const { href, options } = call;
        const shown = shownAddress();

        if (!this.isLive() || !opensOtherPage(call, shown)) return next(call);

        if (isExampleAddress(shown) || isExampleAddress(addressOfCall(call))) return openWhole(call, shown, next);

        let names: string[] = [];
        let isUnfit = false;

        const follow: Partial<VisitOptions> = {
            onBeforeUpdate: (page) => {
                const childPage = page.props.childPage as ChildPageData | undefined;

                isUnfit = !fits(page, childPage);

                if (isUnfit) return keepShown(page);

                if (childPage) names = this.takePage(page, childPage);

                options.onBeforeUpdate?.(page);
            },
            onSuccess: (page) => {
                // The answer does not belong to the page shown, so the page is asked for once more, whole.
                if (isUnfit) return next(call);

                if (names.length > 0) reloadAutomatically({ only: names });

                return options.onSuccess?.(page);
            },
        };

        const headers = { ...options.headers, [SHOWN_PAGE_HEADER]: shown };

        next({ href, options: { ...options, ...follow, only: [CHILD_PAGE], headers } });
    }

    handlers(): RouterHandlers {
        return {
            start: ({ visit }) => {
                if (!opensPage(visit)) this.readNames.set(visit.id, visit.only);
            },
            finish: ({ visit }) => void this.readNames.delete(visit.id),
        };
    }

    /**
     * Makes the answer the page to show, without what only the page shown had. Gives the kept props to read again: those
     * a reload was reading, as it was cancelled or its answer for the page before is thrown away, those the page shown
     * had let go of, and those nothing kept up to date there.
     */
    takePage(page: Page, { kept }: ChildPageData): string[] {
        const unread = [...this.readNames.values()].flat().concat(this.takeUnread());
        const beingRead = new Set(unread.map((name) => name.split(".")[0]));

        dropUnkept(page);

        return kept.filter((name) => beingRead.has(name) || page.props[name] === undefined || !isFollowed(page, name));
    }
}

/**
 * Opens an example, or the page it is of, whole: they share no value. The list of an example stays in place as another of
 * its records opens.
 */
function openWhole(call: RouterCall, shown: string, next: NextVisit): void {
    const preserveState = isExampleAddress(shown) && isExampleAddress(addressOfCall(call));

    next({ href: call.href, options: { ...call.options, preserveState } });
}

/**
 * Whether the call opens another page than the one shown. A prefetch never comes here, and a visit that shows a page before
 * its answer came brings the props of that page itself.
 */
function opensOtherPage(call: RouterCall, shown: string): boolean {
    const { href, options } = call;
    const method = isUrlMethodPair(href) ? href.method : (options.method ?? "get");
    const { only = [], except = [], reset = [], component } = options;

    if (component || !opensPage({ method, only, except, reset })) return false;

    return addressOfCall(call) !== shown;
}

/**
 * Whether the answer can be shown: a page of another component comes whole by itself, and one of the same component was
 * merged into the page shown, which must be the page the server left the props out for.
 */
function fits(page: Page, childPage: ChildPageData | undefined): boolean {
    if (page.component !== usePage().component) return childPage === undefined || childPage.kept.length === 0;

    return childPage?.from === shownAddress();
}

/**
 * Drops what only the page shown had from the page that takes its place.
 */
function dropUnkept(page: Page): void {
    const { kept, dropped } = page.props.childPage as ChildPageData;

    delete page.props.childPage;
    dropped.forEach((name) => drop(page, name));
    stopFollowing(page, kept);
}

/**
 * Has the page shown stay as it is, in place of an answer that does not belong to it.
 */
export function keepShown(page: Page): void {
    const { component, props, url, liveProps, scrollProps } = usePage();

    Object.assign(page, { component, props, url, liveProps, scrollProps, deferredProps: undefined });
}

/**
 * Lets go of the events the page shown listened to for a prop the new page sent anew without any.
 */
function stopFollowing(page: Page, kept: string[]): void {
    const shown = toRaw(usePage().liveProps) ?? {};

    Object.keys(page.liveProps ?? {})
        .filter(
            (name) =>
                !kept.includes(name) && !belongsToTab(name) && toRaw(page.liveProps?.[name]) === toRaw(shown[name]),
        )
        .forEach((name) => delete page.liveProps?.[name]);
}

/**
 * Whether the prop stays right by itself: it is read again when it changes, it is a list that grows, or it never changes.
 */
function isFollowed(page: Page, name: string): boolean {
    const isOnce = Object.values(page.onceProps ?? {}).some(({ prop }) => prop === name);

    return name in (page.liveProps ?? {}) || name in (page.scrollProps ?? {}) || isOnce;
}

function drop(page: Page, name: string): void {
    delete page.props[name];
    delete page.liveProps?.[name];
    delete page.scrollProps?.[name];
}
