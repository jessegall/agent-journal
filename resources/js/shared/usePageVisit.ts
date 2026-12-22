import { router } from "@inertiajs/vue3";
import type { PendingVisit } from "@inertiajs/core";
import { opensPage } from "./childPage";
import { computed, onUnmounted, shallowRef, type Ref } from "vue";

/**
 * The visit to another page that is under way, from its start until it ends: never a partial reload of the page that is
 * open, a prefetch or a visit that keeps its state, such as switching a panel's tab.
 */
function usePageVisitUnderWay(): Ref<PendingVisit | null> {
    const underWay = shallowRef<PendingVisit | null>(null);

    const stopStart = router.on("start", ({ detail: { visit } }) => {
        const isToPage = opensPage(visit) && !visit.prefetch;

        if (isToPage && visit.preserveState === false) underWay.value = visit;
    });

    const stopFinish = router.on("finish", ({ detail: { visit } }) => {
        if (visit.id === underWay.value?.id) underWay.value = null;
    });

    onUnmounted(() => {
        stopStart();
        stopFinish();
    });

    return underWay as Ref<PendingVisit | null>;
}

/**
 * Whether a visit to another page is under way: true from its start until that visit ends. What else the page asks for
 * meanwhile, such as a live update, changes nothing.
 */
export function usePageVisit(): Ref<boolean> {
    const underWay = usePageVisitUnderWay();

    return computed(() => underWay.value !== null);
}

/**
 * The address the visit under way goes to, its path and query, so a page can show at once where it goes; none while no
 * visit is under way.
 */
export function usePageVisitAddress(): Ref<string | null> {
    const underWay = usePageVisitUnderWay();

    return computed(() => (underWay.value === null ? null : addressOf(underWay.value.url)));
}

/** The path and query of the address, as a visit and a link both name it. */
export function addressOf(url: URL | string): string {
    const parsed = new URL(url, window.location.origin);

    return parsed.pathname + parsed.search;
}
