import { nextTick, onBeforeUnmount, ref, watch, type Ref } from "vue";

/**
 * How close to the bottom still counts as at the bottom, in pixels.
 */
const BOTTOM_DISTANCE_LIMIT = 24;

/**
 * How long the pointer stays outside the list before following turns back on, in milliseconds.
 */
const AWAY_MILLISECONDS = 30_000;

/**
 * Keeps a scrolling list at its bottom as new content arrives, unless the reader scrolled up: scrolling away from the
 * bottom stops following, and scrolling back down, or leaving the list with the pointer for thirty seconds, starts it
 * again.
 */
export function useFollowBottom(list: Ref<HTMLElement | null>, content: () => unknown): { isFollowing: Ref<boolean> } {
    const isFollowing = ref(true);
    let awayTimer: number | undefined;

    function isAtBottom(element: HTMLElement): boolean {
        return element.scrollHeight - element.scrollTop - element.clientHeight <= BOTTOM_DISTANCE_LIMIT;
    }

    function noteScroll(): void {
        if (list.value !== null) isFollowing.value = isAtBottom(list.value);
    }

    function startAwayTimer(): void {
        window.clearTimeout(awayTimer);
        awayTimer = window.setTimeout(() => (isFollowing.value = true), AWAY_MILLISECONDS);
    }

    function stopAwayTimer(): void {
        window.clearTimeout(awayTimer);
    }

    async function followNewContent(): Promise<void> {
        if (!isFollowing.value) return;

        await nextTick();
        list.value?.scrollTo({ top: list.value.scrollHeight, behavior: "instant" });
    }

    watch(
        list,
        (element, previous) => {
            previous?.removeEventListener("scroll", noteScroll);
            previous?.removeEventListener("pointerleave", startAwayTimer);
            previous?.removeEventListener("pointerenter", stopAwayTimer);
            element?.addEventListener("scroll", noteScroll, { passive: true });
            element?.addEventListener("pointerleave", startAwayTimer);
            element?.addEventListener("pointerenter", stopAwayTimer);
        },
        { immediate: true },
    );
    watch(content, followNewContent);
    onBeforeUnmount(() => {
        stopAwayTimer();
        list.value?.removeEventListener("scroll", noteScroll);
    });

    return { isFollowing };
}
