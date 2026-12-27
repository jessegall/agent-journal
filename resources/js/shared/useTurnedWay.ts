import { onBeforeUnmount, watch, type Ref } from "vue";

type TurnedWayOptions = { onUp: () => void; onDown: () => void };

const KEYS_UP: readonly string[] = ["ArrowUp", "PageUp", "Home"];
const KEYS_DOWN: readonly string[] = ["ArrowDown", "PageDown", "End"];

/**
 * Says which way the reader turns a list with the wheel, a finger or a key, before the list itself has moved. A part
 * inside the list that scrolls by itself, and a field to write in, turn only themselves.
 */
export function useTurnedWay(list: Ref<HTMLElement | null>, { onUp, onDown }: TurnedWayOptions): void {
    let fingerAt = 0;

    function noteWheel(event: WheelEvent): void {
        if (event.ctrlKey) return;

        noteWay(event.deltaY, event.target);
    }

    function noteFinger(event: TouchEvent): void {
        fingerAt = event.touches[0]?.clientY ?? fingerAt;
    }

    function noteFingerMove(event: TouchEvent): void {
        const before = fingerAt;

        noteFinger(event);
        noteWay(before - fingerAt, event.target);
    }

    function noteKey(event: KeyboardEvent): void {
        if (isWrittenIn(event.target)) return;
        if (KEYS_UP.includes(event.key)) noteWay(-1, event.target);
        if (KEYS_DOWN.includes(event.key)) noteWay(1, event.target);
    }

    function noteWay(distance: number, target: EventTarget | null): void {
        if (list.value === null || distance === 0 || movesInside(list.value, target, distance)) return;

        if (distance > 0) onDown();
        else if (list.value.scrollTop > 0) onUp();
    }

    function listen(element: HTMLElement): void {
        element.addEventListener("wheel", noteWheel, { passive: true });
        element.addEventListener("touchstart", noteFinger, { passive: true });
        element.addEventListener("touchmove", noteFingerMove, { passive: true });
        element.addEventListener("keydown", noteKey);
    }

    function stopListening(element: HTMLElement): void {
        element.removeEventListener("wheel", noteWheel);
        element.removeEventListener("touchstart", noteFinger);
        element.removeEventListener("touchmove", noteFingerMove);
        element.removeEventListener("keydown", noteKey);
    }

    watch(
        list,
        (element, before) => {
            if (before) stopListening(before);
            if (element !== null) listen(element);
        },
        { immediate: true },
    );
    onBeforeUnmount(() => {
        if (list.value !== null) stopListening(list.value);
    });
}

/** Whether something between the target and the list still has room of its own to scroll this way. */
function movesInside(list: HTMLElement, target: EventTarget | null, distance: number): boolean {
    let part = target instanceof Element ? target : null;

    while (part !== null && part !== list) {
        if (hasRoomToScroll(part, distance)) return true;

        part = part.parentElement;
    }

    return false;
}

function hasRoomToScroll(part: Element, distance: number): boolean {
    const room = part.scrollHeight - part.clientHeight;

    if (room <= 1 || !["auto", "scroll"].includes(getComputedStyle(part).overflowY)) return false;

    return distance < 0 ? part.scrollTop > 0 : part.scrollTop < room - 1;
}

function isWrittenIn(target: EventTarget | null): boolean {
    return target instanceof HTMLElement && target.closest("input, textarea, select, [contenteditable=true]") !== null;
}
