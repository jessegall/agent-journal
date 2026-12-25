import { onBeforeUnmount, ref, shallowRef, type Ref, type ShallowRef } from "vue";
import type { ContentsLine } from "../contentsMoves";

/**
 * Drags a line of the contents by its grip: how far it has moved, and the line it would stand under when it is let go.
 * Nothing moves until the pointer did, so a press on the grip alone changes nothing.
 */
export function useContentsDrag(
    list: () => HTMLElement | null,
    lines: () => ContentsLine[],
    drop: (moved: ContentsLine, above: ContentsLine | null) => void,
): {
    moved: ShallowRef<ContentsLine | null>;
    above: ShallowRef<ContentsLine | null>;
    offset: Ref<number>;
    start: (event: PointerEvent, line: ContentsLine) => void;
} {
    const moved = shallowRef<ContentsLine | null>(null);
    const above = shallowRef<ContentsLine | null>(null);
    const offset = ref(0);
    let startY = 0;

    onBeforeUnmount(stop);

    function start(event: PointerEvent, line: ContentsLine): void {
        event.preventDefault();
        startY = event.clientY;
        moved.value = line;
        above.value = null;
        offset.value = 0;
        window.addEventListener("pointermove", follow);
        window.addEventListener("pointerup", letGo);
        window.addEventListener("pointercancel", stop);
        window.addEventListener("keydown", stopWithEscape, true);
    }

    function follow(event: PointerEvent): void {
        offset.value = event.clientY - startY;
        above.value = lineAbove(event.clientY);
    }

    /** The last line whose middle lies above the pointer; for a chapter, only chapters count, each with its pages. */
    function lineAbove(y: number): ContentsLine | null {
        const candidates = lines().filter(({ isChapter }) => !moved.value?.isChapter || isChapter);

        return candidates.findLast((line) => line.part.id !== moved.value?.part.id && middleOf(line) < y) ?? null;
    }

    function middleOf({ part }: ContentsLine): number {
        const element = list()?.querySelector(`[data-contents-line="${part.id}"]`);
        const box = element?.getBoundingClientRect();

        return box === undefined ? Infinity : box.top + box.height / 2;
    }

    function letGo(): void {
        const line = moved.value;
        const target = above.value;
        const hasMoved = Math.abs(offset.value) > 4;

        stop();

        if (line !== null && hasMoved) drop(line, target);
    }

    function stopWithEscape(event: KeyboardEvent): void {
        if (event.key !== "Escape") return;

        event.stopPropagation();
        stop();
    }

    function stop(): void {
        moved.value = null;
        above.value = null;
        offset.value = 0;
        window.removeEventListener("pointermove", follow);
        window.removeEventListener("pointerup", letGo);
        window.removeEventListener("pointercancel", stop);
        window.removeEventListener("keydown", stopWithEscape, true);
    }

    return { moved, above, offset, start };
}
