import { router } from "@inertiajs/vue3";
import { ref, watch } from "vue";
import { newBrowserKey } from "@shared/browserKey";
import type { ExtensionFetchData } from "@/generated/types/core";

/** Opens the version of a look once it is found, but only of the look this page asked for. */
export function useAwaitedLook(fetch: () => ExtensionFetchData | null) {
    const awaited = ref("");

    /** Gives the id to send along with the look that is asked for now. */
    function ask(): string {
        awaited.value = newBrowserKey();

        return awaited.value;
    }

    watch(fetch, (found) => {
        if (found?.state !== "found" || !found.href || found.asked !== awaited.value) return;

        awaited.value = "";
        router.visit(found.href);
    });

    return { awaited, ask };
}
