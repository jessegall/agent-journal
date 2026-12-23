import { computed, ref, watch, type ComputedRef } from "vue";
import type { PanelItemData } from "@generated/types/core";
import { useViewerEvent } from "@shared/useViewerEvent";

const STEP_SHOWN = ".SubagentStepShown";

type StepShown = { agentId: string; step: string; line: string };

/**
 * The subagents of a list with what each does now: every broadcast brings the words of one step, so nothing is asked for.
 * A step older than the shown one is left out, one that waits or is done keeps its own words, and a list that is read again says itself what each does.
 */
export function useSubagentSteps(items: () => PanelItemData[] | undefined): ComputedRef<PanelItemData[] | undefined> {
    const steps = ref<Record<string, StepShown>>({});

    watch(items, () => (steps.value = {}));

    useViewerEvent<StepShown>(STEP_SHOWN, (shown) => {
        const latest = steps.value[shown.agentId];

        if (latest === undefined || shown.step > latest.step) steps.value = { ...steps.value, [shown.agentId]: shown };
    });

    return computed(() =>
        items()?.map((item) => {
            const step = steps.value[item.key];

            return step === undefined || item.iconStatus !== "working" ? item : { ...item, line: step.line };
        }),
    );
}
