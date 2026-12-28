import { onBeforeUnmount, ref, type Ref } from "vue";

/**
 * One activity an agent started, as the status line shows it: its title and a muted subject beside it.
 */
export type ShownActivity = { key: string; title: string; subject: string };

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

/** How long the last command stands with nothing new before the line is still. */
export const STILL_AFTER_MS = 1000;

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

export interface ActivityQueue {
    shown: Ref<ShownActivity | null>;
    isStill: Ref<boolean>;
    start: () => void;
    push: (activity: ShownActivity) => void;
    showAtOnce: (activity: ShownActivity) => void;
    clear: () => void;
}

/**
 * What an agent runs in its turn, shown one at a time for a least time each, and whether the line is still: nothing new
 * came for a second after the turn started or after the last one. It says nothing of what the agent does. Whoever makes
 * the queue clears it once nobody looks at it any more.
 */
export function makeActivityQueue(): ActivityQueue {
    const shown = ref<ShownActivity | null>(null);
    const isStill = ref(false);
    const waiting: ShownActivity[] = [];
    let showingTimer: ReturnType<typeof setTimeout> | null = null;
    let stillTimer: ReturnType<typeof setTimeout> | null = null;

    /** Starts a turn in which the agent ran nothing yet. */
    function start(): void {
        if (shown.value === null) {
            startStillTimer();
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
            startStillTimer();

            return;
        }

        shown.value = next;
        isStill.value = false;
        stopStillTimer();
        showingTimer = setTimeout(showNext, ROLL_MS + showingTime(waiting.length));
    }

    function startStillTimer(): void {
        stopStillTimer();
        stillTimer = setTimeout(() => {
            isStill.value = true;
        }, STILL_AFTER_MS);
    }

    function stopStillTimer(): void {
        if (stillTimer !== null) {
            clearTimeout(stillTimer);
            stillTimer = null;
        }
    }

    /** Shows the activity without any timer, for a line nobody can see now. */
    function showAtOnce(activity: ShownActivity): void {
        clear();
        shown.value = activity;
        isStill.value = true;
    }

    function clear(): void {
        waiting.length = 0;
        shown.value = null;
        isStill.value = false;
        stopStillTimer();

        if (showingTimer !== null) {
            clearTimeout(showingTimer);
            showingTimer = null;
        }
    }

    return { shown, isStill, start, push, showAtOnce, clear };
}

/** The queue of the one agent a component shows, which goes with it. */
export function useActivityQueue(): ActivityQueue {
    const queue = makeActivityQueue();

    onBeforeUnmount(queue.clear);

    return queue;
}
