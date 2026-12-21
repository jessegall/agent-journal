import { router, usePage } from "@inertiajs/vue3";
import { computed, onUnmounted, ref, type ComputedRef } from "vue";
import { historyClaimRegistry } from "@/framework/historyClaims";
import type { ChildScreenTabData, PagePanelData } from "@/generated/types/core";

const UNAVAILABLE = 503;

/** What the viewer asked of the panel beside a page and the server did not answer yet. */
type PanelVisit = {
    id: string;
    href: string;
    isClosing: boolean;
    page?: ChildScreenTabData;
};

/** The panel as it shows now, and how its content stands. */
export type PanelVisitState = {
    shownPanel: ComputedRef<PagePanelData>;
    isLoading: ComputedRef<boolean>;
    hasFailed: ComputedRef<boolean>;
    tryAgain: () => void;
    close: () => void;
};

/**
 * Opens, switches and closes the panel beside a page the moment the viewer asks for it, before the server answers: a
 * visit to an address below the page's own is one to its panel. The page keeps its state and its place on such a visit,
 * also on one by the browser's back button, and one that fails is told in the panel.
 */
export function usePanelVisit(
    panel: () => PagePanelData,
    namedPages: () => readonly ChildScreenTabData[],
): PanelVisitState {
    const page = usePage();
    const visit = ref<PanelVisit | null>(null);
    const failed = ref(false);

    // An update holds the server for a moment: the visit is sent again by itself, and the panel waits for it.
    let isHeld = false;

    const isLoading = computed(() => visit.value !== null && !visit.value.isClosing);
    const hasFailed = computed(() => isLoading.value && failed.value);

    const shownPanel = computed(() => {
        if (visit.value === null) return panel();

        return visit.value.isClosing ? closedPanel(panel()) : openedPanel(panel(), visit.value.page);
    });

    const stops = [
        router.on("before", (event) => {
            const asked = event.detail.visit;
            const isToPage = asked.method === "get" && asked.only.length === 0 && !asked.prefetch && !asked.async;

            if (!isToPage) return;

            const next = panelVisitTo(asked.url, asked.id);

            if (next === null) {
                forget();

                return;
            }

            asked.preserveState = true;
            asked.preserveScroll = true;

            // Another listener may still stop the visit, such as a question about unsaved work.
            queueMicrotask(() => {
                if (event.defaultPrevented) return;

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
            if (detail.visit.id === visit.value?.id && !failed.value && !isHeld) forget();
        }),
        historyClaimRegistry.add(visitThroughHistory),
    ];

    onUnmounted(() => stops.forEach((stop) => stop()));

    /**
     * Reads the panel of the address the browser went back or forward to, in place of the whole page as it once was, which
     * would be drawn anew and without what came in since.
     */
    function visitThroughHistory(url: URL): boolean {
        if (panelVisitTo(url, "") === null) return false;

        router.visit(url, { replace: true });

        return true;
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

    function panelVisitTo(url: URL, id: string): PanelVisit | null {
        const path = url.pathname;
        const { openKey, closeHref, tabs } = panel();
        const ownPath = closeHref === undefined ? undefined : pathOf(closeHref);

        if (path === pathOf(page.url)) return null;
        if (path === ownPath) return openKey === undefined ? null : { id, href: url.href, isClosing: true };

        const named = [...tabs, ...namedPages()].find(({ href }) => isAtOrBelow(path, pathOf(href)));
        const isBelowPage = ownPath !== undefined && path.startsWith(`${ownPath}/`);

        return named !== undefined || isBelowPage ? { id, href: url.href, isClosing: false, page: named } : null;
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

    return { shownPanel, isLoading, hasFailed, tryAgain, close };
}

function pathOf(href: string): string {
    return new URL(href, window.location.origin).pathname;
}

function isAtOrBelow(path: string, parent: string): boolean {
    return path === parent || path.startsWith(`${parent}/`);
}

function closedPanel(panel: PagePanelData): PagePanelData {
    return { ...panel, openKey: undefined, heading: undefined, backHref: undefined };
}

/** The panel with the page open; one whose page is not named has no name yet either. */
function openedPanel(panel: PagePanelData, page: ChildScreenTabData | undefined): PagePanelData {
    return { ...panel, openKey: page?.key ?? "", heading: page?.label ?? "", backHref: undefined };
}
