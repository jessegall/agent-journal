import { router, usePage } from "@inertiajs/vue3";
import type { Page, VisitOptions } from "@inertiajs/core";
import { toRaw } from "vue";
import { belongsToTab, namesOfTab, readsTab } from "@shared/tabProps";
import { read as tabAddress } from "@/routes/tab";
import { reloadAutomatically } from "@shared/automaticRequests";
import type { NextVisit, RouterCall, RouterHandlers, RouterMiddleware } from "./routerMiddleware";

/** The address that sends what the tab keeps, whichever page is shown. */
const TAB_ADDRESS = tabAddress().url;

/** The name of the answer of that address, in place of that of a page. */
const TAB_COMPONENT = "tab";

type TabValues = Pick<Page, "props" | "liveProps" | "scrollProps">;

/**
 * Keeps what belongs to the browser tab over every page. It is read at an address of its own, so no read of it ends with the
 * page it began on, and each answer is joined with the page shown by then. A page that comes in, or that the browser goes back
 * to, gets the values of the page before it.
 */
export class TabValuesMiddleware implements RouterMiddleware {
    /** The names whose read the browser ended by itself, as it does with every read when it goes back. */
    private readonly ended = new Set<string>();

    /** What the tab held when the browser went back or forward. */
    private held: TabValues | undefined;

    /** The list of what the server sends only once, by which Inertia gives those values to the next page. */
    private onceProps: Page["onceProps"];

    /**
     * Keeps what the tab holds before the browser shows a page as it once was; called before Inertia starts.
     */
    watchHistory(): void {
        window.addEventListener("popstate", () => (this.held = valuesOfTab()));
    }

    visit(call: RouterCall, next: NextVisit): void {
        const { href, options } = call;
        const { method = "get" } = options;

        if (method !== "get" || !readsTab(options.only)) return next(call);

        next({ href: tabAddressOf(href), options: { ...options, ...this.joining(options) } });
    }

    handlers(): RouterHandlers {
        return {
            beforeUpdate: ({ page }) => {
                keepTabIn(page, valuesOfTab());
                this.onceProps = page.onceProps;
            },
            navigate: ({ page }) => {
                this.onceProps = page.onceProps;
                this.restore();
            },
        };
    }

    private joining(options: VisitOptions): Partial<VisitOptions> {
        const { only = [], reset = [] } = options;

        return {
            onBeforeUpdate: (page) => {
                if (page.component === TAB_COMPONENT) joinWithShown(page, this.onceProps);

                options.onBeforeUpdate?.(page);
            },
            onFinish: (visit) => {
                const keepsValues = this.held && reset.length === 0;

                if (visit.cancelled && keepsValues) only.forEach((name) => this.ended.add(name));

                options.onFinish?.(visit);
            },
        };
    }

    /**
     * Gives the page the browser went back to what the tab held just before, and reads again what was being read.
     */
    private restore(): void {
        const { held } = this;
        const names = [...this.ended];

        this.held = undefined;
        this.ended.clear();

        if (held === undefined) return;

        const page = { ...withoutTab(shownPage()) };

        keepTabIn(page, held);
        router.replace({ ...page, preserveScroll: true, preserveState: true } as Parameters<typeof router.replace>[0]);

        if (names.length > 0) reloadAutomatically({ only: names });
    }
}

/**
 * The address of the tab with the query of the read, as that names the part of a list to read.
 */
function tabAddressOf(href: RouterCall["href"]): string {
    const url = new URL(typeof href === "string" || href instanceof URL ? href : href.url, window.location.origin);

    return url.pathname === TAB_ADDRESS ? url.pathname + url.search : TAB_ADDRESS;
}

/** The page shown, as Inertia holds it. */
function shownPage(): TabValues & Pick<Page, "component" | "url"> {
    const { component, props, url, liveProps, scrollProps } = usePage();

    return { component, props: toRaw(props), url, liveProps: toRaw(liveProps), scrollProps: toRaw(scrollProps) };
}

function valuesOfTab(): TabValues {
    const { props, liveProps, scrollProps } = shownPage();

    return { props: ofTab(props), liveProps: ofTab(liveProps), scrollProps: ofTab(scrollProps) } as TabValues;
}

function ofTab<Value>(values: Record<string, Value> = {}): Record<string, Value> {
    return Object.fromEntries(Object.entries(values).filter(([name]) => belongsToTab(name)));
}

function notOfTab<Value>(values: Record<string, Value> = {}): Record<string, Value> {
    return Object.fromEntries(Object.entries(values).filter(([name]) => !belongsToTab(name)));
}

function withoutTab<Shown extends TabValues>(page: Shown): Shown {
    const { props, liveProps, scrollProps } = page;

    return { ...page, props: notOfTab(props), liveProps: notOfTab(liveProps), scrollProps: notOfTab(scrollProps) };
}

/**
 * Gives a page what the tab holds, but for a prop the page brings itself.
 */
function keepTabIn(page: TabValues, held: TabValues): void {
    const missing = namesOfTab().filter((name) => page.props[name] === undefined && held.props[name] !== undefined);

    if (missing.length === 0) return;

    const isMissing = (path: string): boolean => missing.includes(path.split(".")[0]!);
    const missingIn = <Value>(values: Record<string, Value> = {}): Record<string, Value> =>
        Object.fromEntries(Object.entries(values).filter(([path]) => isMissing(path)));

    page.props = { ...page.props, ...missingIn(held.props) } as Page["props"];
    page.liveProps = { ...page.liveProps, ...missingIn(held.liveProps) };
    page.scrollProps = { ...page.scrollProps, ...missingIn(held.scrollProps) };
}

/**
 * Makes the answer the page shown, with the values it brings joined into those the tab holds. The list of what is sent
 * only once stays, as a page on its way gets those values by it.
 */
function joinWithShown(response: Page, onceProps: Page["onceProps"]): void {
    const shown = shownPage();
    const props = { ...shown.props };
    const { mergeProps = [], prependProps = [] } = response;

    for (const name of namesOfTab()) {
        if (response.props[name] !== undefined) props[name] = joined(props[name], response.props[name]);
    }

    for (const path of mergeProps)
        joinList(props, shown.props, path, (held, added) => [...held, ...added]);
    for (const path of prependProps)
        joinList(props, shown.props, path, (held, added) => [...added, ...held]);

    Object.assign(response, {
        ...shown,
        props,
        liveProps: { ...shown.liveProps, ...ofTab(response.liveProps) },
        scrollProps: { ...shown.scrollProps, ...ofTab(response.scrollProps) },
        onceProps,
        mergeProps: undefined,
        prependProps: undefined,
        deferredProps: undefined,
    });
}

/**
 * The held value with what the answer brings of it. A chat and its conversation are records by name, and what stands in
 * them comes whole.
 */
function joined(held: unknown, added: unknown): unknown {
    if (!isRecord(held) || !isRecord(added)) return added;

    const values = Object.entries(added).map(([key, value]) => {
        const before = held[key];

        return [key, isRecord(before) && isRecord(value) ? { ...before, ...value } : value];
    });

    return { ...held, ...Object.fromEntries(values) };
}

/**
 * Joins a further part of a list with the ones the tab holds, where the answer brings that part alone.
 */
function joinList(
    props: Page["props"],
    shown: Page["props"],
    path: string,
    join: (held: unknown[], added: unknown[]) => unknown[],
): void {
    const steps = path.split(".");
    const last = steps.pop()!;
    const held = valueAt(shown, steps)?.[last];
    const list = valueAt(props, steps);
    const added = list?.[last];

    if (list && belongsToTab(path) && Array.isArray(held) && Array.isArray(added)) list[last] = join(held, added);
}

function valueAt(props: Record<string, unknown>, steps: string[]): Record<string, unknown> | undefined {
    const value = steps.reduce<unknown>((inner, step) => (isRecord(inner) ? inner[step] : undefined), props);

    return isRecord(value) ? value : undefined;
}

function isRecord(value: unknown): value is Record<string, unknown> {
    return typeof value === "object" && value !== null && !Array.isArray(value);
}
