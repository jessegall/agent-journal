import { nextTick, onBeforeUnmount, ref, watch, type Ref } from "vue";
import { useTurnedWay } from "./useTurnedWay";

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
 * How long a list that was put at a place still fills up, in milliseconds: what comes in then is jumped to, so a list
 * that just opened never scrolls before the eyes of the reader.
 */
const OPENING_MILLISECONDS = 1_000;

/**
 * Keeps a scrolling list at its bottom, from the moment it shows and as new content arrives, gliding down a short way
 * and jumping a long one, unless the reader turned up: the smallest move up stops following at once, and scrolling back
 * down to it, or leaving the list with the pointer for thirty seconds, starts it again. A list that is read while the
 * pointer is elsewhere, as beside a box to write in, leaves that last one out. What only grows, such as a text that is
 * laid out later, is followed at once, without a glide.
 */
export function useFollowBottom(
    list: Ref<HTMLElement | null>,
    content: () => unknown,
    { followsWhenAway = true }: { followsWhenAway?: boolean } = {},
): { isFollowing: Ref<boolean>; followAgain: () => Promise<void>; standAt: (top: number) => void } {
    const isFollowing = ref(true);
    const observer = new ResizeObserver(followGrowth);
    let isGliding = false;
    let hasTurnedUp = false;
    let awayTimer: number | undefined;
    let lastScrollTop = 0;
    let openedAt = Number.NEGATIVE_INFINITY;

    function isAtBottom(element: HTMLElement): boolean {
        return element.scrollHeight - element.scrollTop - element.clientHeight <= BOTTOM_DISTANCE_LIMIT;
    }

    function noteScroll(): void {
        if (list.value === null) return;

        const isScrollingUp = list.value.scrollTop < lastScrollTop;

        lastScrollTop = list.value.scrollTop;

        if (isScrollingUp) isFollowing.value &&= isAtBottom(list.value);
        else if (!hasTurnedUp && isAtBottom(list.value)) isFollowing.value = true;
    }

    /** Lets go of the bottom before the list has moved, so nothing that comes in pulls the reader down again. */
    function letGo(): void {
        hasTurnedUp = true;
        isFollowing.value = false;

        if (list.value === null || !isGliding) return;

        isGliding = false;
        list.value.scrollTo({ top: list.value.scrollTop, behavior: "instant" });
    }

    function noteTurnDown(): void {
        hasTurnedUp = false;

        if (list.value !== null && isAtBottom(list.value)) isFollowing.value = true;
    }

    function startFollowing(): void {
        hasTurnedUp = false;
        isFollowing.value = true;
    }

    function scrollBehaviourTo(element: HTMLElement): ScrollBehavior {
        const distance = element.scrollHeight - element.scrollTop - element.clientHeight;
        const isReducedMotion = window.matchMedia?.("(prefers-reduced-motion: reduce)").matches ?? false;
        const isOpening = Date.now() - openedAt < OPENING_MILLISECONDS;
        const isGlide = distance < element.clientHeight * GLIDE_LIMIT && !isReducedMotion && !isOpening;

        return isGlide ? "smooth" : "instant";
    }

    function startAwayTimer(): void {
        if (!followsWhenAway) return;

        window.clearTimeout(awayTimer);
        awayTimer = window.setTimeout(startFollowing, AWAY_MILLISECONDS);
    }

    function stopAwayTimer(): void {
        window.clearTimeout(awayTimer);
    }

    async function followNewContent(): Promise<void> {
        if (!isFollowing.value) return;

        await nextTick();

        if (list.value === null) return;

        goToBottom(list.value);
    }

    async function followAgain(): Promise<void> {
        startFollowing();

        await nextTick();

        if (list.value !== null) goToBottom(list.value);
    }

    function goToBottom(element: HTMLElement): void {
        const behavior = scrollBehaviourTo(element);

        isGliding = behavior === "smooth" && !isAtBottom(element);
        observeSizes(element);
        element.scrollTo({ top: element.scrollHeight, behavior });
    }

    function endGlide(): void {
        isGliding = false;
        followGrowth();
    }

    function followGrowth(): void {
        if (list.value === null || !isFollowing.value || isGliding) return;

        list.value.scrollTo({ top: list.value.scrollHeight, behavior: "instant" });
    }

    function observeSizes(element: HTMLElement): void {
        observer.observe(element);

        for (const child of element.children) observer.observe(child);
    }

    /** Puts the list at a place at once, and follows from there only when that is the bottom. */
    function standAt(top: number): void {
        if (list.value === null) return;

        isGliding = false;
        hasTurnedUp = false;
        openedAt = Date.now();
        list.value.scrollTo({ top, behavior: "instant" });
        lastScrollTop = list.value.scrollTop;
        isFollowing.value = isAtBottom(list.value);
        observeSizes(list.value);
    }

    async function showBottom(): Promise<void> {
        await nextTick();

        if (list.value === null) return;

        observeSizes(list.value);
        followGrowth();
    }

    watch(
        list,
        (element, previous) => {
            if (element !== null && !previous) void showBottom();

            observer.disconnect();
            previous?.removeEventListener("scroll", noteScroll);
            previous?.removeEventListener("scrollend", endGlide);
            previous?.removeEventListener("pointerleave", startAwayTimer);
            previous?.removeEventListener("pointerenter", stopAwayTimer);
            element?.addEventListener("scroll", noteScroll, { passive: true });
            element?.addEventListener("scrollend", endGlide);
            element?.addEventListener("pointerleave", startAwayTimer);
            element?.addEventListener("pointerenter", stopAwayTimer);
        },
        { immediate: true },
    );
    watch(content, followNewContent);
    useTurnedWay(list, { onUp: letGo, onDown: noteTurnDown });
    onBeforeUnmount(() => {
        stopAwayTimer();
        observer.disconnect();
        list.value?.removeEventListener("scroll", noteScroll);
        list.value?.removeEventListener("scrollend", endGlide);
    });

    return { isFollowing, followAgain, standAt };
}
