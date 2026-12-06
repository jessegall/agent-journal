import { currentProjectHeaders } from "@/composables/useProject";
import { useHttp } from "@inertiajs/vue3";
import { onPurge, protectedViewGeneration } from "@shared/protectedView";
import { onScopeDispose, ref, shallowRef, watch } from "vue";

/**
 * One side panel's current record, discarded when its key changes or the panel closes.
 */
export function usePanelRecord<T>(address: (record: string) => string, recordKey: () => string) {
    const reading = useHttp<Record<string, never>, T>({});
    const shown = shallowRef<T | null>(null);
    const failed = ref(false);

    watch(recordKey, async (key, _, onCleanup) => {
        let active = true;
        const scope = protectedViewGeneration.value;
        const isCurrent = () => active && scope === protectedViewGeneration.value;
        onCleanup(() => {
            active = false;
            reading.cancel();
            reading.response = null;
        });
        shown.value = null;
        failed.value = false;

        try {
            const answer = await reading.get(address(key), { headers: currentProjectHeaders() });

            if (isCurrent()) {
                shown.value = answer ?? null;
                failed.value = answer === undefined;
            }
        } catch {
            if (isCurrent()) failed.value = true;
        }
    }, { immediate: true });

    const stop = onPurge(() => {
        reading.cancel();
        shown.value = null;
        reading.response = null;
    });
    onScopeDispose(stop);

    return { shown, failed };
}
