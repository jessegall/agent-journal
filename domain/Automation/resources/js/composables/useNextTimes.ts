import { useHttp } from "@inertiajs/vue3";
import { onBeforeUnmount, ref, watch } from "vue";
import { show as nextTimesRoute } from "@generated/routes/automation_times";
import type { NextTimeData, NextTimesData, TimeTriggerData } from "@generated/types/automation";
import { useDelayedWork } from "@shared/useDelayedWork";

/**
 * The milliseconds a form stands still before its next times are read.
 */
export const PREVIEW_PAUSE = 250;

/**
 * The next times of a time in a form, read from the server each time the form changes: null while there is nothing to
 * show, as the form is not complete.
 */
export function useNextTimes(trigger: () => TimeTriggerData) {
    const times = ref<NextTimeData[] | null>(null);
    const request = useHttp<Record<string, never>, NextTimesData>({});
    const reading = useDelayedWork(read, PREVIEW_PAUSE);
    let newest = 0;

    async function read(): Promise<void> {
        const requestNumber = ++newest;

        request.cancel();

        const output = await request
            .transform(() => trigger())
            .post(nextTimesRoute().url)
            .catch(() => null);

        if (requestNumber === newest) times.value = output?.times ?? null;
    }

    watch(trigger, () => reading.askFor(), { deep: true, immediate: true });

    onBeforeUnmount(() => request.cancel());

    return { times };
}
