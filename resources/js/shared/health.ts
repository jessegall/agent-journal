import { usePage } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, ref, shallowRef, watch, type ComputedRef, type Ref } from "vue";
import { useViewerEvent } from "@shared/useViewerEvent";
import type { HealthSummaryData, SolvedAlertData } from "@generated/types/core";

// The alerts on the journal's health, as every page shows an owner: from the page when it loads, and after that from the
// broadcast, which brings the whole summary, so an alert shows also while the web app itself hangs.

const SUMMARY_SHOWN = ".HealthSummaryShown";

const SOLVED_SHOWN_MILLISECONDS = 8000;

/** The summary a broadcast brought after the page was read. */
const broadcast = shallowRef<HealthSummaryData | null>(null);

/** The summary as it is now; none for a user who does not own the journal. */
export function useHealth(): ComputedRef<HealthSummaryData | null> {
    const page = usePage();

    return computed(() => broadcast.value ?? page.props.health ?? null);
}

/** Keeps the summary up to date for every component that shows it; the frame of the pages calls it once. */
export function useHealthBroadcasts(): void {
    const page = usePage();

    useViewerEvent<{ summary: HealthSummaryData }>(SUMMARY_SHOWN, ({ summary }) => (broadcast.value = summary));

    watch(
        () => page.props.health,
        () => (broadcast.value = null),
    );

    onBeforeUnmount(() => (broadcast.value = null));
}

/** The alert that was solved a moment ago, for a few seconds or until it is hidden. */
export function useSolvedAlert(): { solved: Readonly<Ref<SolvedAlertData | null>>; hide: () => void } {
    const health = useHealth();
    const solved = ref<SolvedAlertData | null>(null);
    let timer: number | undefined;
    let shownId: string | null = null;

    watch(
        () => health.value?.solved ?? null,
        (latest) => {
            if (latest === null || latest.id === shownId) return;

            shownId = latest.id;
            solved.value = latest;
            window.clearTimeout(timer);
            timer = window.setTimeout(hide, SOLVED_SHOWN_MILLISECONDS);
        },
        { immediate: true },
    );

    onBeforeUnmount(() => window.clearTimeout(timer));

    function hide(): void {
        solved.value = null;
    }

    return { solved, hide };
}
