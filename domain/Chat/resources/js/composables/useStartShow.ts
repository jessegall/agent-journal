import { computed, onBeforeUnmount, ref, shallowRef, watch, type ComputedRef } from "vue";
import type { AgentStartsData } from "@generated/types/chat";

/** How long each step still to come takes to be drawn once the agent is ready, in milliseconds. */
const STEP_MS = 600;

/** How long the finished drawing stays before it fades, in milliseconds. */
const LINGER_MS = 2500;

/** How long the drawing takes to fade, in milliseconds. */
const FADE_MS = 600;

type Phase = "none" | "playing" | "finishing" | "lingering" | "fading";

/** The phases in which the drawing stands alone, with nothing of the chat beside it. */
const ALONE: readonly Phase[] = ["playing", "finishing", "lingering"];

/**
 * The start of an agent as the chat plays it under its messages, once per chat: it plays to its end even when the agent
 * is ready sooner, stays a moment, and fades while the rest of the chat comes in. A start that failed is no show: it stays
 * in the chat with what can be done about it.
 */
export function useStartShow(
    given: () => AgentStartsData | null,
    chatKey: () => string,
): {
    shown: ComputedRef<AgentStartsData | null>;
    isShowing: ComputedRef<boolean>;
    isAlone: ComputedRef<boolean>;
    isFading: ComputedRef<boolean>;
} {
    const phase = ref<Phase>("none");
    const held = shallowRef<AgentStartsData | null>(null);
    let timer: number | undefined;
    let hasPlayed = false;

    const shown = computed(() => (phase.value === "none" ? null : held.value));
    const isShowing = computed(() => phase.value !== "none");
    const isAlone = computed(() => ALONE.includes(phase.value));
    const isFading = computed(() => phase.value === "fading");

    function follow(starts: AgentStartsData | null): void {
        if (starts !== null && isNoShow(starts)) {
            window.clearTimeout(timer);
            phase.value = "none";

            return;
        }

        if (starts !== null) {
            if ((phase.value === "none" && !hasPlayed) || phase.value === "playing") {
                phase.value = "playing";
                held.value = starts;
                hasPlayed = true;
            }

            return;
        }

        if (phase.value === "playing") finish();
    }

    function finish(): void {
        const starts = held.value;

        if (starts === null || isNoShow(starts)) {
            phase.value = "none";

            return;
        }

        phase.value = "finishing";
        drawNextStep();
    }

    function drawNextStep(): void {
        const starts = held.value;
        const next = starts === null ? null : withNextStepDone(starts);

        if (next === null) {
            if (starts !== null) held.value = { ...starts, title: starts.readyTitle ?? starts.title };

            phase.value = "lingering";
            timer = window.setTimeout(fade, LINGER_MS);

            return;
        }

        held.value = next;
        timer = window.setTimeout(drawNextStep, STEP_MS);
    }

    function fade(): void {
        phase.value = "fading";
        timer = window.setTimeout(() => (phase.value = "none"), FADE_MS);
    }

    function followAnotherChat(): void {
        window.clearTimeout(timer);
        phase.value = "none";
        held.value = null;
        hasPlayed = false;
        follow(given());
    }

    watch(given, follow, { immediate: true });
    watch(chatKey, followAnotherChat);

    onBeforeUnmount(() => window.clearTimeout(timer));

    return { shown, isShowing, isAlone, isFading };
}

/** Whether the start is no show: it failed, or its turn ended without the agent answering. */
function isNoShow(starts: AgentStartsData): boolean {
    return starts.starts.some(
        (start) =>
            start.status === "failed" ||
            start.status === "abandoned" ||
            start.steps.some((step) => step.status === "failed"),
    );
}

/** The starts with their first step that is not done yet marked done; none when every step is done. */
function withNextStepDone(starts: AgentStartsData): AgentStartsData | null {
    const pending = starts.starts.findIndex((start) => start.steps.some((step) => step.status !== "done"));

    if (pending === -1) return null;

    return {
        ...starts,
        starts: starts.starts.map((start, place) => {
            if (place !== pending) return start;

            const stepIndex = start.steps.findIndex((step) => step.status !== "done");

            return {
                ...start,
                steps: start.steps.map((step, index) => (index === stepIndex ? { ...step, status: "done" } : step)),
            };
        }),
    };
}
