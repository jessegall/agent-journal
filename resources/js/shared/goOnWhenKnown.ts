import { watch } from "vue";
import { goToStep } from "@shared/nextStep";
import type { NextStepData } from "@generated/types/core";

/**
 * Goes on to the next step once, as soon as it is known, on the first look too: a step that waits on something outside the
 * page moves on by itself. The step keeps its own way there for a visit that was stopped.
 */
export function goOnWhenKnown(nextStep: () => NextStepData | null): void {
    const stop = watch(
        nextStep,
        (step) => {
            if (!step) return;

            queueMicrotask(() => stop());
            goToStep(step);
        },
        { immediate: true },
    );
}
