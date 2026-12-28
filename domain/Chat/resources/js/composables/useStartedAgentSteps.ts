import { computed, ref, watch, type ComputedRef } from "vue";
import type { PanelItemData } from "@generated/types/core";
import { useViewerEvent } from "@shared/useViewerEvent";

const STEP_SHOWN = ".StartedAgentStepShown";

type StepShown = { agentId: string; step: string; line: string };

/**
 * The children of a list with what each does now: every broadcast brings the words of one step, so nothing is asked for.
 * A step older than the shown one is left out, one that waits or is done keeps its own words, and a list that is read again says itself what each does.
 */
export function useStartedAgentSteps(items: () => PanelItemData[]): ComputedRef<PanelItemData[]> {
    const steps = ref<Record<string, StepShown>>({});

    watch(items, () => (steps.value = {}));

    useViewerEvent<StepShown>(STEP_SHOWN, (shown) => {
        const item = items().find(({ key }) => key === shown.agentId);
        const latest = steps.value[shown.agentId];
        const isNews = latest === undefined || (shown.step > latest.step && shown.line !== latest.line);

        if (item !== undefined && isNews) steps.value = { ...steps.value, [shown.agentId]: shown };
    });

    const drawn = new WeakMap<PanelItemData, PanelItemData>();

    /** The item with the words of its step, the same object for as long as both stay the same. */
    function withStep(item: PanelItemData): PanelItemData {
        const step = steps.value[item.key];

        if (step === undefined || item.iconStatus !== "working") return item;

        const before = drawn.get(item);

        if (before?.line === step.line) return before;

        const changed = { ...item, line: step.line };

        drawn.set(item, changed);

        return changed;
    }

    return computed(() => items().map(withStep));
}
