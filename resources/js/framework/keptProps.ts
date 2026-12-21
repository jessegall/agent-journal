import { router, usePage } from "@inertiajs/vue3";
import { toRaw } from "vue";
import type { Page, PendingVisit } from "@inertiajs/core";
import { reloadAutomatically } from "@shared/automaticRequests";
import type { KeptPropsData } from "@generated/types/core";
import type { RouterHandlers, RouterMiddleware } from "./routerMiddleware";

/**
 * The header that names the address the browser shows.
 */
export const SHOWN_PAGE_HEADER = "Journal-Shown-Page";

/**
 * Sends only what a page adds to the one shown: each visit names the address shown, the server leaves out the props both
 * pages have in common, and those are put back from the shown page just before the new one shows.
 */
export class KeptPropsMiddleware implements RouterMiddleware {
    /**
     * The props each reload under way reads, by the id of its visit.
     */
    private readonly readNames = new Map<string, string[]>();

    /**
     * The kept props to read again once the new page shows, as a reload of them for the page before it is dropped.
     */
    private staleNames: string[] = [];

    /**
     * The address whose page must bring every prop, as the browser could not put back what was left out of it.
     */
    private wholeAddress: string | null = null;

    constructor(private readonly isLive: () => boolean) {}

    handlers(): RouterHandlers {
        return {
            before: ({ visit }) => this.nameShownPage(visit),
            start: ({ visit }) => this.noteReload(visit),
            finish: ({ visit }) => {
                this.readNames.delete(visit.id);
                this.askWholeAgain();
            },
            beforeUpdate: ({ page }) => this.putBack(page),
            success: () => this.readStaleAgain(),
        };
    }

    private nameShownPage(visit: PendingVisit): void {
        const shown = shownAddress();
        const isPartial = visit.only.length > 0 || visit.except.length > 0 || visit.reset.length > 0;
        const leavesPage = addressOf(visit.url) !== shown;

        const isWhole = addressOf(visit.url) === this.wholeAddress;
        const opensPage = visit.method === "get" && !isPartial && !isWhole && leavesPage;

        if (isWhole) this.wholeAddress = null;

        if (opensPage && this.isLive()) {
            visit.headers = { ...visit.headers, [SHOWN_PAGE_HEADER]: shown };
        }
    }

    private noteReload(visit: PendingVisit): void {
        if (visit.only.length > 0) this.readNames.set(visit.id, visit.only);
    }

    private putBack(page: Page): void {
        const kept = page.props.keptProps as KeptPropsData | undefined;

        if (!kept) return;

        const shown = usePage();
        const hasAll = kept.names.every((name) => shown.props[name] !== undefined);

        delete page.props.keptProps;

        if (kept.from !== shownAddress() || !hasAll) {
            this.openWhole(page);

            return;
        }

        for (const name of kept.names) {
            page.props[name] = shown.props[name];
            keepEntry(name, shown.liveProps, (entries) => (page.liveProps = { ...entries, ...page.liveProps }));
            keepEntry(name, shown.scrollProps, (entries) => (page.scrollProps = { ...entries, ...page.scrollProps }));
        }

        const beingRead = new Set([...this.readNames.values()].flat());
        this.staleNames = kept.names.filter((name) => beingRead.has(name));
    }

    /**
     * Has the shown page stay until the server gave the new one with every prop, which is asked for once the visit under
     * way ended.
     */
    private openWhole(page: Page): void {
        const { component, props, url, liveProps, scrollProps } = usePage();

        this.wholeAddress = page.url;
        Object.assign(page, { component, props, url, liveProps: toRaw(liveProps), scrollProps: toRaw(scrollProps) });
    }

    private askWholeAgain(): void {
        if (this.wholeAddress !== null) router.visit(this.wholeAddress);
    }

    private readStaleAgain(): void {
        const names = this.staleNames;

        this.staleNames = [];

        if (names.length > 0) reloadAutomatically({ only: names });
    }
}

/**
 * Passes on the entry a prop has in the page's own data about its props, when it has one.
 */
function keepEntry<Entry>(
    name: string,
    entries: Record<string, Entry> | undefined,
    keep: (entries: Record<string, Entry>) => void,
): void {
    const entry = entries?.[name];

    if (entry !== undefined) keep({ [name]: entry });
}

function shownAddress(): string {
    return addressOf(new URL(usePage().url, window.location.origin));
}

function addressOf(url: URL): string {
    return url.pathname + url.search;
}
