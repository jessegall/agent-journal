import { onBeforeUnmount, ref, type Ref } from "vue";

/**
 * One command an agent started, as the status line shows it: the program and the arguments after it.
 */
export type ShownActivity = { key: string; program: string; arguments: string };

/** How long a command takes to roll into place: the old one leaves, then the new one rises. */
export const ROLL_MS = 330;

/** The least time a command shows once it has rolled into place. */
export const LONGEST_SHOWING_MS = 250;

/** The least time a command shows however full the queue is. */
export const SHORTEST_SHOWING_MS = 50;

/** How much each queued command from the fifth on takes off the time a command shows. */
export const SHORTENING_PER_COMMAND_MS = 50;

/** The queue length from which the time a command shows gets shorter. */
export const SHORTENING_FROM_LENGTH = 5;

/** The most commands the queue holds; the oldest is dropped past it. */
export const QUEUE_LIMIT = 20;

/** How long the last command shows with nothing new before the agent is taken to be thinking. */
export const THINKING_AFTER_MS = 5000;

/**
 * The time a command shows while this many wait behind it: 250 ms, 50 ms less for each from the fifth on, never under
 * 50 ms, so a full queue clears.
 */
export function showingTime(waiting: number): number {
    if (waiting < SHORTENING_FROM_LENGTH) {
        return LONGEST_SHOWING_MS;
    }

    const shortened = LONGEST_SHOWING_MS - (waiting - SHORTENING_FROM_LENGTH + 1) * SHORTENING_PER_COMMAND_MS;

    return Math.max(SHORTEST_SHOWING_MS, shortened);
}

/**
 * What an agent runs in its turn, shown one at a time for a least time each, and whether it is thinking: nothing new
 * came for five seconds after the turn started or after the last one.
 */
export function useActivityQueue(): {
    shown: Ref<ShownActivity | null>;
    isThinking: Ref<boolean>;
    start: () => void;
    push: (activity: ShownActivity) => void;
    clear: () => void;
} {
    const shown = ref<ShownActivity | null>(null);
    const isThinking = ref(false);
    const waiting: ShownActivity[] = [];
    let showingTimer: ReturnType<typeof setTimeout> | null = null;
    let thinkingTimer: ReturnType<typeof setTimeout> | null = null;

    /** Starts a turn in which the agent ran nothing yet. */
    function start(): void {
        if (shown.value === null) {
            startThinkingTimer();
        }
    }

    function push(activity: ShownActivity): void {
        waiting.push(activity);

        if (waiting.length > QUEUE_LIMIT) {
            waiting.shift();
        }

        if (showingTimer === null) {
            showNext();
        }
    }

    function showNext(): void {
        const next = waiting.shift();

        if (next === undefined) {
            showingTimer = null;
            startThinkingTimer();

            return;
        }

        shown.value = next;
        isThinking.value = false;
        stopThinkingTimer();
        showingTimer = setTimeout(showNext, ROLL_MS + showingTime(waiting.length));
    }

    function startThinkingTimer(): void {
        stopThinkingTimer();
        thinkingTimer = setTimeout(() => {
            isThinking.value = true;
        }, THINKING_AFTER_MS);
    }

    function stopThinkingTimer(): void {
        if (thinkingTimer !== null) {
            clearTimeout(thinkingTimer);
            thinkingTimer = null;
        }
    }

    function clear(): void {
        waiting.length = 0;
        shown.value = null;
        isThinking.value = false;
        stopThinkingTimer();

        if (showingTimer !== null) {
            clearTimeout(showingTimer);
            showingTimer = null;
        }
    }

    onBeforeUnmount(clear);

    return { shown, isThinking, start, push, clear };
}
