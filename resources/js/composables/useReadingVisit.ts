import { router } from "@inertiajs/vue3";
import { refDebounced } from "@vueuse/core";
import { computed, onUnmounted, ref, type Ref } from "vue";
import { opensPage } from "@shared/childPage";

const UNAVAILABLE = 503;

const LATE_MILLISECONDS = 150;

/** Where a reader is on the way to, whether that takes long enough to show it, and what did not come. */
export type ReadingVisit = {
    loadingPath: Ref<string | null>;
    isLate: Ref<boolean>;
    failed: Ref<string | null>;
};

/**
 * Follows the visit to another reading page, so the contents mark it before the server answers and the page itself says
 * that it did not load, in place of the pop-up another visit gets.
 */
export function useReadingVisit(isReadingPage: (path: string) => boolean): ReadingVisit {
    const loadingPath = ref<string | null>(null);
    const failed = ref<string | null>(null);
    const pathBefore = refDebounced(loadingPath, LATE_MILLISECONDS);
    const isLate = computed(() => loadingPath.value !== null && pathBefore.value !== null);

    // An update holds the server for a moment: the visit is sent again by itself.
    let isHeld = false;

    function noteFailure(): boolean | undefined {
        if (loadingPath.value === null) return undefined;

        failed.value = loadingPath.value;

        return false;
    }

    const stops = [
        router.on("start", ({ detail: { visit } }) => {
            if (!opensPage(visit) || visit.prefetch) return;

            isHeld = false;
            failed.value = null;
            loadingPath.value = isReadingPage(visit.url.pathname) ? visit.url.pathname : null;
        }),
        router.on("networkError", noteFailure),
        router.on("httpException", ({ detail: { response } }) => {
            isHeld = response.status === UNAVAILABLE;

            return isHeld || response.status < 500 ? undefined : noteFailure();
        }),
        router.on("finish", ({ detail: { visit } }) => {
            if (!isHeld && visit.url.pathname === loadingPath.value) loadingPath.value = null;
        }),
    ];

    onUnmounted(() => stops.forEach((stop) => stop()));

    return { loadingPath, isLate, failed };
}
