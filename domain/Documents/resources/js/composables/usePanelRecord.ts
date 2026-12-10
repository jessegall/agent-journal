import { HttpResponseError } from "@inertiajs/core";
import { useHttp } from "@inertiajs/vue3";
import { currentProjectHeaders } from "@shared/projectHeaders";
import { acceptedViewScope, onPurge, protectedViewGeneration } from "@shared/protectedView";
import { onScopeDispose, readonly, ref, shallowRef, watch } from "vue";

/**
 * Where a side panel's record stands: nothing to read, reading, shown, refused to this viewer, or lost on the way.
 */
export type PanelRecordStatus = "hidden" | "loading" | "shown" | "unavailable" | "failed";

const REFUSED_STATUSES = [401, 403, 404, 419];

function statusOf(error: unknown): number {
    return error instanceof HttpResponseError ? error.response.status : 0;
}

/**
 * One side panel's current record, read only while the shell's admitted scope holds and discarded when its key
 * changes, a purge clears the views or the panel closes.
 */
export function usePanelRecord<T>(
    address: (record: string) => string,
    recordKey: () => string,
    isPanelData: (value: unknown) => value is T,
) {
    const reading = useHttp<Record<string, never>, unknown>({});
    const shown = shallowRef<T | null>(null);
    const status = ref<PanelRecordStatus>("hidden");
    const retries = ref(0);

    function clear(): void {
        reading.cancel();
        reading.response = null;
        shown.value = null;
        status.value = "hidden";
    }

    function show(value: unknown): void {
        if (value === null) {
            status.value = "unavailable";
        } else if (isPanelData(value)) {
            shown.value = value;
            status.value = "shown";
        } else {
            status.value = "failed";
        }
    }

    async function read(key: string, isCurrent: () => boolean): Promise<void> {
        status.value = "loading";
        try {
            const value = await reading.get(address(key), { headers: currentProjectHeaders() });
            if (!isCurrent()) return;
            show(value);
        } catch (error) {
            if (isCurrent()) status.value = REFUSED_STATUSES.includes(statusOf(error)) ? "unavailable" : "failed";
        }
    }

    function retry(): void {
        retries.value++;
    }

    const stopPurge = onPurge(clear);
    onScopeDispose(() => {
        stopPurge();
        clear();
    });

    watch([recordKey, acceptedViewScope, retries], ([key, scope], _, onCleanup) => {
        let owned = true;
        const generation = protectedViewGeneration.value;
        onCleanup(() => {
            owned = false;
            clear();
        });
        if (scope === null) return;
        void read(key, () => owned && key === recordKey() && acceptedViewScope.value === scope
            && generation === protectedViewGeneration.value);
    }, { immediate: true, flush: "sync" });

    return { shown, status: readonly(status), retry };
}
