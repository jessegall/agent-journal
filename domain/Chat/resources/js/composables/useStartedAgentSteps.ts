import { computed, onScopeDispose, shallowReactive, watch, type ComputedRef } from "vue";
import type { PanelItemData } from "@generated/types/core";
import { useViewerEvent } from "@shared/useViewerEvent";
import { makeActivityQueue, type ActivityQueue } from "./useActivityQueue";

const STEP_SHOWN = ".StartedAgentStepShown";

type StepShown = { agentId: string; step: string; line: string; isThinking: boolean };

/** What one child agent did since the list was read: its commands in their queue, and its newest step. */
type AgentSteps = { queue: ActivityQueue; newest: StepShown; isReadSince: boolean };

/**
 * The children of a list with what each does now: every broadcast brings the words of one step, so nothing is asked for.
 * A command stays in sight as long as in the line of the chat's own agent, and an agent thinks again only once nothing
 * new came for a while. One that waits or is done keeps its own words, without delay.
 */
export function useStartedAgentSteps(items: () => PanelItemData[]): ComputedRef<PanelItemData[]> {
    const stepsOf = shallowReactive(new Map<string, AgentSteps>());
    const drawn = new WeakMap<PanelItemData, PanelItemData>();

    watch(items, (read, before) => {
        for (const [key, steps] of stepsOf) {
            const item = read.find((held) => held.key === key);

            if (item?.iconStatus !== "working") letGo(key, steps);
            else if (!before.includes(item)) stepsOf.set(key, { ...steps, isReadSince: true });
        }
    });

    onScopeDispose(() => stepsOf.forEach((steps, key) => letGo(key, steps)));

    useViewerEvent<StepShown>(STEP_SHOWN, (step) => {
        const item = items().find(({ key }) => key === step.agentId);
        const before = stepsOf.get(step.agentId);

        const isOld = before !== undefined && step.step <= before.newest.step;

        if (item?.iconStatus !== "working" || isOld) return;

        const queue = before?.queue ?? makeActivityQueue();

        stepsOf.set(step.agentId, { queue, newest: step, isReadSince: false });

        if (step.isThinking) queue.start();
        else if (document.hidden) queue.showAtOnce(activityOf(step));
        else queue.push(activityOf(step));
    });

    function activityOf({ step, line }: StepShown) {
        return { key: step, title: line, subject: "" };
    }

    function letGo(key: string, { queue }: AgentSteps): void {
        queue.clear();
        stepsOf.delete(key);
    }

    function lineOf(item: PanelItemData): string | null {
        const steps = stepsOf.get(item.key);

        if (steps === undefined || item.iconStatus !== "working") return item.line;

        const { queue, newest, isReadSince } = steps;

        if (!queue.isStill.value) return queue.shown.value?.title ?? item.line;

        return isReadSince ? item.line : newest.line;
    }

    /** The item with the words of its step, the same object for as long as both stay the same. */
    function withStep(item: PanelItemData): PanelItemData {
        const line = lineOf(item);

        if (line === item.line) return item;

        const before = drawn.get(item);

        if (before?.line === line) return before;

        const changed = { ...item, line };

        drawn.set(item, changed);

        return changed;
    }

    return computed(() => items().map(withStep));
}
