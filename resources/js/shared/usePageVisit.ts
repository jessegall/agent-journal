import { router } from "@inertiajs/vue3";
import { onUnmounted, ref, type Ref } from "vue";

/**
 * Whether a visit to another page is under way: true from its start until it ends, never for a partial reload of the
 * page that is open.
 */
export function usePageVisit(): Ref<boolean> {
    const isVisiting = ref(false);

    const stopStart = router.on("start", (event) => {
        isVisiting.value = event.detail.visit.only.length === 0 && event.detail.visit.method === "get";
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
