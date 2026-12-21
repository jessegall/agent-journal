import { onBeforeUnmount, onMounted, watch, type Ref } from "vue";

/** The largest part of the chat that what came before the sent message may keep above it. */
const SHARE_ABOVE = 0.4;

/** The most empty space above the first turn that shows, in pixels, as at the top of the chat. */
const GAP_ABOVE = 22;

/**
 * Keeps space below the message the viewer sent last, so it stands near the top of the chat with only what came since the
 * message before it above, never cut, and the reply is written into that space without moving the page. The space shrinks as the
 * reply grows; a chat the viewer sent nothing in has none.
 */
export function useReplySpace(
    list: Ref<HTMLElement | null>,
    space: Ref<HTMLElement | null>,
    sentTurn: () => HTMLElement | null,
    content: () => unknown,
): void {
    const observer = new ResizeObserver(measure);

    function measure(): void {
        if (list.value === null || space.value === null) return;

        space.value.style.height = `${missingHeight(list.value, space.value, sentTurn())}px`;
    }

    watch(content, measure, { flush: "post" });

    onMounted(() => {
        if (list.value === null) return;

        observer.observe(list.value);

        for (const element of list.value.children) if (element !== space.value) observer.observe(element);
    });

    onBeforeUnmount(() => observer.disconnect());
}

/** The height that is missing below the sent message to bring it to the top; none without one. */
function missingHeight(list: HTMLElement, space: HTMLElement, turn: HTMLElement | null): number {
    if (turn === null) return 0;

    const written = layoutTop(space) - layoutTop(turn);

    return Math.max(0, list.clientHeight - heightAbove(turn, list) - written);
}

/**
 * The height that stays above the sent message: the whole turns back to the message before it that fit, and the gap
 * over the first of them.
 */
function heightAbove(turn: HTMLElement, list: HTMLElement): number {
    let first = turn;

    for (let before = turnBefore(turn); before !== null; before = turnBefore(before)) {
        const height = layoutTop(turn) - layoutTop(before) + gapAbove(before, list);

        if (height > list.clientHeight * SHARE_ABOVE) break;

        first = before;

        if (before.querySelector("[id^='message-']") !== null) break;
    }

    return layoutTop(turn) - layoutTop(first) + gapAbove(first, list);
}

/** The empty space over the turn, so nothing of what stands above it shows. */
function gapAbove(turn: HTMLElement, list: HTMLElement): number {
    const above = turn.previousElementSibling;
    const start = list.getBoundingClientRect().top - list.scrollTop;
    const end = above instanceof HTMLElement ? layoutTop(above) + above.getBoundingClientRect().height : start;

    return Math.min(GAP_ABOVE, Math.max(0, layoutTop(turn) - end));
}

/** The turn before this one; none for the first. */
function turnBefore(turn: HTMLElement): HTMLElement | null {
    let previous = turn.previousElementSibling;

    while (previous !== null && !previous.matches("[data-turn]")) previous = previous.previousElementSibling;

    return previous instanceof HTMLElement ? previous : null;
}

/** Where the element stands on the screen to a part of a pixel, leaving out a glide it is in the middle of. */
function layoutTop(element: HTMLElement): number {
    return element.getBoundingClientRect().top - new DOMMatrix(getComputedStyle(element).transform).m42;
}
