import { onBeforeUnmount, onMounted, watch, type Ref } from "vue";

/** The largest part of the chat that the message before the sent one may keep above it. */
const SHARE_ABOVE = 0.25;

/**
 * Keeps space below the message the viewer sent last, so it stands at the top of the chat with only the end of the
 * message before it above, and the reply is written into that space without moving the page. The space shrinks as the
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

    const above = layoutTop(turn) - previousTop(turn, list);
    const shownAbove = Math.min(above, list.clientHeight * SHARE_ABOVE);
    const written = layoutTop(space) - layoutTop(turn);

    return Math.max(0, list.clientHeight - shownAbove - written);
}

/** Where the turn before this one starts; the top of the chat for the first one. */
function previousTop(turn: HTMLElement, list: HTMLElement): number {
    let previous = turn.previousElementSibling;

    while (previous !== null && !previous.matches("[data-turn]")) previous = previous.previousElementSibling;

    return previous instanceof HTMLElement ? layoutTop(previous) : list.getBoundingClientRect().top - list.scrollTop;
}

/** Where the element stands on the screen to a part of a pixel, leaving out a glide it is in the middle of. */
function layoutTop(element: HTMLElement): number {
    return element.getBoundingClientRect().top - new DOMMatrix(getComputedStyle(element).transform).m42;
}
