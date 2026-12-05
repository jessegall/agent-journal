import { ref, watch, type Ref } from "vue";
import { load, type Loader } from "@shared/loaders";

/**
 * The record a side panel shows, read through its loader whenever the panel's record key changes: shown once it
 * arrives, failed when it could not be read.
 */
export function usePanelRecord<O>(
    loader: Loader<{ recordKey: string }, O>,
    recordKey: () => string,
): { shown: Ref<O | null>; failed: Ref<boolean> } {
    const shown = ref<O | null>(null) as Ref<O | null>;
    const failed = ref(false);

    function read(key: string): void {
        shown.value = null;
        failed.value = false;
        load(loader, { recordKey: key }).then(
            (reply) => {
                if (reply.status === "ok") shown.value = reply.value;
                else failed.value = true;
            },
            () => (failed.value = true),
        );
    }

    watch(recordKey, read, { immediate: true });

    return { shown, failed };
}
