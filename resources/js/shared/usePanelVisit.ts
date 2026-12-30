import { router, usePage } from "@inertiajs/vue3";
import { computed, onUnmounted, ref, type ComputedRef } from "vue";
import { historyClaimRegistry } from "@/framework/historyClaims";
import type { ChildScreenTabData, PagePanelData } from "@/generated/types/core";
import { opensPage } from "@shared/childPage";
import { keepReturn } from "@shared/panelReturns";
import { pathOf } from "@shared/pathOf";
import type { RecordPageVisit } from "@shared/recordPageVisit";

const UNAVAILABLE = 503;

/** What the viewer asked of the panel beside a page and the server did not answer yet. */
type PanelVisit = {
    id: string;
    href: string;
    isClosing: boolean;
    isWithinRecord: boolean;
    page?: ChildScreenTabData;
};

/** The panel as it shows now, and how its content stands. */
export type PanelVisitState = {
    shownPanel: ComputedRef<PagePanelData>;
    isLoading: ComputedRef<boolean>;
    hasFailed: ComputedRef<boolean>;
    recordPageVisit: ComputedRef<RecordPageVisit | null>;
    tryAgain: () => void;
    close: () => void;
};

/**
 * Opens, switches and closes the panel beside a page the moment the viewer asks for it, before the server answers: a
 * visit to an address below the page's own is one to its panel. The page keeps its state and its place on such a visit,
 * also on one by the browser's back button, and one that fails is told in the panel. A visit to another page of the open
 * record keeps the record too: it only learns which of its pages was asked for. One to another part of the open panel, which
 * its query names, keeps the panel as it stands. An address below the page that is one of the other pages of its menu
 * leaves the page, and moves no panel. Where a page was opened from is kept, for Back.
 */
export function usePanelVisit(
    panel: () => PagePanelData,
    namedPages: () => readonly ChildScreenTabData[],
    otherPages: () => readonly string[] = () => [],
): PanelVisitState {
    const page = usePage();
    const visit = ref<PanelVisit | null>(null);
    const failed = ref(false);

    // An update holds the server for a moment: the visit is sent again by itself, and the panel waits for it.
    let isHeld = false;

    const isLoading = computed(() => visit.value !== null && !visit.value.isClosing && !visit.value.isWithinRecord);
    const hasFailed = computed(() => isLoading.value && failed.value);

    const recordPageVisit = computed(() =>
        visit.value?.isWithinRecord ? { path: pathOf(visit.value.href), hasFailed: failed.value } : null,
    );

    const shownPanel = computed(() => {
        if (visit.value === null || visit.value.isWithinRecord) return panel();

        return visit.value.isClosing ? closedPanel(panel()) : openedPanel(panel(), visit.value.page);
    });

    const stops = [
        router.on("before", (event) => {
            const asked = event.detail.visit;
            const isToPage = opensPage(asked) && !asked.prefetch && !asked.async;

            if (!isToPage) return;

            const next = panelVisitTo(asked.url, asked.id);
            const from = addressToReturnTo();

            if (next === null) {
                if (differsOnlyInQuery(asked.url)) {
                    asked.preserveState = true;
                    asked.preserveScroll = true;
                }

                forget();

                return;
            }

            asked.preserveState = true;
            asked.preserveScroll = true;

            // Another listener may still stop the visit, such as a question about unsaved work.
            queueMicrotask(() => {
                if (event.defaultPrevented) return;

                if (!next.isClosing && !next.isWithinRecord) keepReturn(pathOf(next.href), from);

                visit.value = next;
                failed.value = false;
                isHeld = false;
            });
        }),
        router.on("navigate", forget),
        router.on("networkError", noteFailure),
        router.on("httpException", ({ detail }) => {
            isHeld = detail.response.status === UNAVAILABLE;

            return isHeld ? undefined : noteFailure();
        }),
        router.on("finish", ({ detail }) => {
            const isKept = failed.value || isHeld;

            if (detail.visit.id === visit.value?.id && !isKept) forget();
        }),
        historyClaimRegistry.add(visitThroughHistory),
    ];

    onUnmounted(() => stops.forEach((stop) => stop()));

    /**
     * Reads the panel of the address the browser went back or forward to, in place of the whole page as it once was, which
     * would be drawn anew and without what came in since.
     */
    function visitThroughHistory(url: URL): boolean {
        if (panelVisitTo(url, "") === null && !differsOnlyInQuery(url)) return false;

        router.visit(url, { replace: true });

        return true;
    }

    /** The address shown now; without the panel only the page itself, not what it was asked for, such as one message. */
    function addressToReturnTo(): string {
        const { closeHref } = panel();
        const isPanelClosed = closeHref !== undefined && pathOf(closeHref) === pathOf(page.url);

        return isPanelClosed ? closeHref : page.url;
    }

    function forget(): void {
        visit.value = null;
        failed.value = false;
    }

    /** Tells the failure in the panel, in place of the pop-up any other visit gets. */
    function noteFailure(): boolean | undefined {
        if (visit.value === null) return undefined;
        if (visit.value.isClosing) {
            forget();

            return undefined;
        }

        failed.value = true;

        return false;
    }

    /** Whether the address is that of the open panel with another query, such as a page of a dashboard. */
    function differsOnlyInQuery(url: URL): boolean {
        const shown = new URL(page.url, window.location.origin);

        return panel().openKey !== undefined && url.pathname === shown.pathname && url.search !== shown.search;
    }

    function panelVisitTo(url: URL, id: string): PanelVisit | null {
        const path = url.pathname;
        const { openKey, closeHref, recordHref, tabs } = panel();
        const ownPath = closeHref === undefined ? undefined : pathOf(closeHref);

        // A card that is a tab is open at the page's own path, so that path closes it too.
        if (path === ownPath)
            return openKey === undefined ? null : { id, href: url.href, isClosing: true, isWithinRecord: false };
        if (path === pathOf(page.url) || isOtherPage(path, ownPath)) return null;

        const named = [...tabs, ...namedPages()].find(({ href }) => isAtOrBelow(path, pathOf(href)));
        const isBelowPage = ownPath !== undefined && path.startsWith(`${ownPath}/`);

        if (named === undefined && !isBelowPage) return null;

        const isWithinRecord = recordHref !== undefined && isAtOrBelow(path, pathOf(recordHref));

        return { id, href: url.href, isClosing: false, isWithinRecord, page: named };
    }

    function isOtherPage(path: string, ownPath: string | undefined): boolean {
        const others = otherPages().map(pathOf);

        return others.some((other) => other !== ownPath && isAtOrBelow(path, other));
    }

    function tryAgain(): void {
        if (visit.value !== null) router.visit(visit.value.href);
    }

    /** Closes the panel; one that was opened and did not come yet is only left. */
    function close(): void {
        const { openKey, closeHref } = panel();

        if (openKey === undefined) {
            router.cancelAll({ async: false });
            forget();
        } else if (closeHref !== undefined) {
            router.visit(closeHref);
        }
    }

    return { shownPanel, isLoading, hasFailed, recordPageVisit, tryAgain, close };
}

function isAtOrBelow(path: string, parent: string): boolean {
    return path === parent || path.startsWith(`${parent}/`);
}

function closedPanel(panel: PagePanelData): PagePanelData {
    return {
        ...panel,
        openKey: undefined,
        heading: undefined,
        backHref: undefined,
        recordHref: undefined,
        hasCustomHeader: false,
    };
}

/** The panel with the page open; one whose page is not named has no name yet either. */
function openedPanel(panel: PagePanelData, page: ChildScreenTabData | undefined): PagePanelData {
    return {
        ...panel,
        openKey: page?.key ?? "",
        heading: page?.label ?? "",
        backHref: undefined,
        recordHref: undefined,
        hasCustomHeader: false,
    };
}
