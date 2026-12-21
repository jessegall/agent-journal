import { router } from "@inertiajs/vue3";
import { onUnmounted, ref, type Ref } from "vue";

/**
 * Whether a visit to another page is under way: true from its start until that visit ends, never for a partial reload of
 * the page that is open, a prefetch or a visit that keeps its state, such as switching a panel's tab. What else the page
 * asks for meanwhile, such as a live update, changes nothing.
 */
export function usePageVisit(): Ref<boolean> {
    const isVisiting = ref(false);
    let visitId: string | null = null;

    const stopStart = router.on("start", ({ detail: { visit } }) => {
        const isToPage = visit.only.length === 0 && visit.method === "get" && !visit.prefetch;

        if (!isToPage || visit.preserveState !== false) return;

        visitId = visit.id;
        isVisiting.value = true;
    });

    const stopFinish = router.on("finish", ({ detail: { visit } }) => {
        if (visit.id === visitId) isVisiting.value = false;
    });

    onUnmounted(() => {
        stopStart();
        stopFinish();
    });

    return isVisiting;
}
