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
 * How far the list glides, in heights of its own; a longer way is jumped.
 */
const GLIDE_LIMIT = 2;

/**
 * Keeps a scrolling list at its bottom, from the moment it shows and as new content arrives, gliding down a short way and
 * jumping a long one, unless the reader scrolled up: scrolling up away from the bottom stops following, and scrolling back
 * down, or leaving the list with the pointer for thirty seconds, starts it again.
 */
export function useFollowBottom(
    list: Ref<HTMLElement | null>,
    content: () => unknown,
): { isFollowing: Ref<boolean>; followAgain: () => Promise<void> } {
    const isFollowing = ref(true);
    let awayTimer: number | undefined;
    let lastScrollTop = 0;

    function isAtBottom(element: HTMLElement): boolean {
        return element.scrollHeight - element.scrollTop - element.clientHeight <= BOTTOM_DISTANCE_LIMIT;
    }

    function noteScroll(): void {
        if (list.value === null) return;

        const isScrollingUp = list.value.scrollTop < lastScrollTop;

        lastScrollTop = list.value.scrollTop;

        if (isScrollingUp || isAtBottom(list.value)) isFollowing.value = isAtBottom(list.value);
    }

    function scrollBehaviourTo(element: HTMLElement): ScrollBehavior {
        const distance = element.scrollHeight - element.scrollTop - element.clientHeight;
        const isReducedMotion = window.matchMedia?.("(prefers-reduced-motion: reduce)").matches ?? false;

        return distance < element.clientHeight * GLIDE_LIMIT && !isReducedMotion ? "smooth" : "instant";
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

        if (list.value === null) return;

        list.value.scrollTo({ top: list.value.scrollHeight, behavior: scrollBehaviourTo(list.value) });
    }

    async function followAgain(): Promise<void> {
        isFollowing.value = true;

        await nextTick();

        if (list.value === null) return;

        list.value.scrollTo({ top: list.value.scrollHeight, behavior: scrollBehaviourTo(list.value) });
    }

    async function showBottom(): Promise<void> {
        await nextTick();

        list.value?.scrollTo({ top: list.value.scrollHeight, behavior: "instant" });
    }

    watch(
        list,
        (element, previous) => {
            if (element !== null && !previous) void showBottom();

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

    return { isFollowing, followAgain };
}
