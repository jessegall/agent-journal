import { computed, ref, watch } from "vue";
import type { ProcessProgressData } from "@/generated/types/core";

/** From how far on a guess says something. */
const LOWEST_PERCENTAGE = 20;

/** How many guesses in a row have to agree. */
const GUESSES = 5;

/** How far the longest and the shortest of them may lie apart, as a share of the longest. */
const SPREAD = 0.2;

const MINUTE = 60_000;

/**
 * The whole minutes a process still needs, guessed from how long it took so far; null while the guesses do not agree,
 * and for a process with a next step, as nobody knows how long that one takes.
 */
export function useTimeLeft(progress: () => ProcessProgressData | null, elapsedMs: () => number) {
    const durations = ref<number[]>([]);

    const minutesLeft = computed(() => {
        const [shortest, longest] = [Math.min(...durations.value), Math.max(...durations.value)];
        const areAgreed = durations.value.length === GUESSES && longest - shortest <= longest * SPREAD;

        if (!areAgreed) return null;

        const average = durations.value.reduce((sum, duration) => sum + duration, 0) / GUESSES;

        return Math.max(1, Math.round((average - elapsedMs()) / MINUTE));
    });

    function guess(percentage: number | undefined): void {
        const isTooEarly = percentage === undefined || percentage < LOWEST_PERCENTAGE;

        if (isTooEarly || (progress()?.step ?? 1) > 1) {
            durations.value = [];

            return;
        }

        durations.value = [...durations.value, (elapsedMs() * 100) / percentage].slice(-GUESSES);
    }

    watch(() => progress()?.percentage, guess, { immediate: true });

    return { minutesLeft };
}
