import { computed, onScopeDispose, ref, watch, type ComputedRef } from "vue";
import { prefersReducedMotion } from "@shared/reducedMotion";

/**
 * How many blocks show at once, and how long the next ones wait, in milliseconds.
 */
const BLOCKS_AT_ONCE = 2;
const NEXT_BLOCKS_DELAY = 45;

/**
 * The blocks of a text that grows, the new ones a few at a time when many arrive together, so the text grows evenly
 * instead of in one jump. What is there at the start shows whole.
 */
export function useGradualBlocks<T>(blocks: () => T[]): ComputedRef<T[]> {
    const shownCount = ref(blocks().length);
    let timer: number | undefined;

    function showMore(): void {
        const count = blocks().length;

        window.clearTimeout(timer);
        shownCount.value = prefersReducedMotion() ? count : Math.min(count, shownCount.value + BLOCKS_AT_ONCE);

        if (shownCount.value < count) timer = window.setTimeout(showMore, NEXT_BLOCKS_DELAY);
    }

    watch(() => blocks().length, showMore, { flush: "sync" });
    onScopeDispose(() => window.clearTimeout(timer));

    return computed(() => blocks().slice(0, shownCount.value));
}
