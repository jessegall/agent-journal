import { watch, type Ref } from "vue";
import { prefersReducedMotion } from "@shared/reducedMotion";

const GLIDE_MILLISECONDS = 320;
const GLIDE_EASING = "cubic-bezier(0.22, 0.7, 0.3, 1)";

/**
 * Has each turn of the chat glide from where it stood to where a change puts it, such as the line the agent thinks about
 * when a step comes in above it. A turn that comes or goes moves by itself, and older turns that load above move nothing.
 * Nothing glides while the reader stands higher up. The place before gives where a turn stood before the last change.
 */
export function useGlidingTurns(
    list: Ref<HTMLElement | null>,
    content: () => unknown,
    isFollowing: Ref<boolean>,
): { positionBefore: (turn: HTMLElement) => number } {
    let positions = new Map<HTMLElement, number>();
    let first: Element | undefined;

    function recordPositions(): void {
        const turns = turnsOf(list.value);

        positions = new Map(turns.map((turn) => [turn, shownTop(turn)]));
        first = turns[0];
    }

    function glide(): void {
        const turns = turnsOf(list.value);

        if (!isFollowing.value || turns[0] !== first || prefersReducedMotion()) return;

        for (const turn of turns) glideFrom(turn, positions.get(turn));
    }

    function positionBefore(turn: HTMLElement): number {
        return positions.get(turn) ?? turn.offsetTop;
    }

    watch(content, recordPositions, { flush: "pre" });
    watch(content, glide, { flush: "post" });

    return { positionBefore };
}

function turnsOf(list: HTMLElement | null): HTMLElement[] {
    return [...(list?.querySelector("[data-chat-entries]")?.children ?? [])] as HTMLElement[];
}

/** Where the turn shows now, also halfway through a glide. */
function shownTop(turn: HTMLElement): number {
    return turn.offsetTop + new DOMMatrix(getComputedStyle(turn).transform).m42;
}

function glideFrom(turn: HTMLElement, top: number | undefined): void {
    const distance = top === undefined ? 0 : top - turn.offsetTop;

    if (Math.abs(distance) < 1) return;

    turn.animate([{ transform: `translateY(${distance}px)` }, { transform: "none" }], {
        duration: GLIDE_MILLISECONDS,
        easing: GLIDE_EASING,
        id: "glide",
    });
}
