import { router } from "@inertiajs/vue3";
import { onUnmounted, ref, type Ref } from "vue";

/**
 * Whether a visit to another page is under way: true from its start until it ends, never for a partial reload of the
 * page that is open or a visit that keeps its state, such as switching a panel's tab.
 */
export function usePageVisit(): Ref<boolean> {
    const isVisiting = ref(false);

    const stopStart = router.on("start", (event) => {
        const visit = event.detail.visit;

        isVisiting.value = visit.only.length === 0 && visit.method === "get" && visit.preserveState === false;
    });

    const stopFinish = router.on("finish", () => {
        isVisiting.value = false;
    });

    onUnmounted(() => {
        stopStart();
        stopFinish();
    });

    return isVisiting;
}
