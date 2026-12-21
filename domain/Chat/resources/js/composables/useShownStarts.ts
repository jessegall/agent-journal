import { computed, onBeforeUnmount, ref, shallowRef, watch, type ComputedRef, type Ref } from "vue";
import type { ChatShowPage } from "@generated/types/chat";

type AgentStarts = NonNullable<ChatShowPage["agentStarts"]>;

/** For how long a start shows nothing in the chat, in milliseconds, so a quick one passes without a word. */
const QUIET_MS = 1000;

/**
 * The agents that get ready, as the chat shows them under its messages: from a second on, until the one agent begins to
 * answer. The chat keeps the height it had then, so the answer comes in their place and nothing else moves. In sight says
 * whether the reader sees them now.
 */
export function useShownStarts(
    given: () => AgentStarts | null | undefined,
    isAnswering: () => boolean,
    chatKey: () => string,
    entries: Ref<HTMLElement | null>,
    block: Ref<HTMLElement | null>,
): { shown: ComputedRef<AgentStarts | null>; keptHeight: Ref<number>; isInSight: Ref<boolean> } {
    const isDue = ref(false);
    const answeredId = shallowRef<string | null>(null);
    const keptHeight = ref(0);
    const isInSight = ref(false);
    const sight = new IntersectionObserver((seen) => (isInSight.value = seen.at(-1)?.isIntersecting ?? false));
    let dueTimer: number | undefined;

    const onlyId = computed(() => {
        const starts = given()?.starts ?? [];

        return starts.length === 1 ? starts[0].id : null;
    });

    const isAnswered = computed(() => onlyId.value !== null && (isAnswering() || answeredId.value === onlyId.value));
    const shown = computed(() => (isDue.value && !isAnswered.value ? (given() ?? null) : null));

    function waitUntilDue(starts: AgentStarts | null | undefined): void {
        window.clearTimeout(dueTimer);

        if (!starts) {
            isDue.value = false;

            return;
        }

        const milliseconds = Math.max(...starts.starts.map((start) => start.secondsRunning)) * 1000;
        const hasFailed = starts.starts.some((start) => start.status === "failed");

        if (isDue.value || hasFailed || milliseconds >= QUIET_MS) isDue.value = true;
        else dueTimer = window.setTimeout(() => (isDue.value = true), QUIET_MS - milliseconds);
    }

    // The text an agent thinks about goes again before its answer is there, which brings its start not back.
    function rememberReplied(isAnswered: boolean): void {
        if (isAnswered) answeredId.value = onlyId.value;
    }

    function keepHeight(now: AgentStarts | null, before: AgentStarts | null | undefined): void {
        const list = entries.value?.parentElement;

        if (now === null && before && list) keptHeight.value = list.offsetHeight;
    }

    function watchSight(element: HTMLElement | null): void {
        sight.disconnect();
        isInSight.value = false;

        if (element !== null) sight.observe(element);
    }

    watch(given, waitUntilDue, { immediate: true });
    watch(isAnswered, rememberReplied);
    watch(shown, keepHeight, { flush: "pre" });
    watch(chatKey, () => (keptHeight.value = 0), { flush: "post" });
    watch(block, watchSight);

    onBeforeUnmount(() => {
        window.clearTimeout(dueTimer);
        sight.disconnect();
    });

    return { shown, keptHeight, isInSight };
}
