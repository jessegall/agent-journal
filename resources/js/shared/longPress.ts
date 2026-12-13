/** How long a touch holds still before it opens a menu. */
export const LONG_PRESS_MILLISECONDS = 500;

/** How far a touch may move and still be a long press. */
const STILL_DISTANCE = 10;

/** Where a long press ended up, with the element it started on. */
export type LongPress = { element: Element; left: number; top: number };

/**
 * Listens for a long press of a touch: one finger held still for half a second where the start allows it. Moving,
 * scrolling, cancelling or a second finger stops it; the click after a long press and the browser's own touch menu on
 * the same spot are swallowed. Gives back the function that stops listening.
 */
export function listenForLongPress(
    allows: (element: Element) => boolean,
    onPress: (press: LongPress) => void,
): () => void {
    let timer: ReturnType<typeof setTimeout> | null = null;
    let start: { x: number; y: number; id: number } | null = null;
    let swallowsClick = false;
    let swallowsMenu = false;

    function stop(): void {
        if (timer !== null) clearTimeout(timer);

        timer = null;
        start = null;
    }

    function down(event: PointerEvent): void {
        const element = event.target instanceof Element ? event.target : null;

        swallowsClick = false;
        swallowsMenu = false;

        if (start !== null) return stop();
        if (event.pointerType !== "touch" || element === null || !allows(element)) return;

        start = { x: event.clientX, y: event.clientY, id: event.pointerId };
        timer = setTimeout(() => press(element, event.clientX, event.clientY), LONG_PRESS_MILLISECONDS);
    }

    function press(element: Element, left: number, top: number): void {
        stop();
        swallowsClick = true;
        swallowsMenu = true;
        onPress({ element, left, top });
    }

    function move(event: PointerEvent): void {
        const isFar = start !== null && Math.hypot(event.clientX - start.x, event.clientY - start.y) > STILL_DISTANCE;

        if (isFar) stop();
    }

    function up(event: PointerEvent): void {
        if (start?.id === event.pointerId) stop();
    }

    function click(event: MouseEvent): void {
        if (!swallowsClick) return;

        swallowsClick = false;
        event.preventDefault();
        event.stopPropagation();
    }

    function menu(event: MouseEvent): void {
        const isTouchMenu = timer !== null || swallowsMenu;

        swallowsMenu = false;

        if (!isTouchMenu) return;

        event.preventDefault();
        event.stopImmediatePropagation();
    }

    document.addEventListener("pointerdown", down, true);
    document.addEventListener("pointermove", move, true);
    document.addEventListener("pointerup", up, true);
    document.addEventListener("pointercancel", stop, true);
    document.addEventListener("scroll", stop, true);
    document.addEventListener("click", click, true);
    document.addEventListener("contextmenu", menu, true);

    return () => {
        stop();
        document.removeEventListener("pointerdown", down, true);
        document.removeEventListener("pointermove", move, true);
        document.removeEventListener("pointerup", up, true);
        document.removeEventListener("pointercancel", stop, true);
        document.removeEventListener("scroll", stop, true);
        document.removeEventListener("click", click, true);
        document.removeEventListener("contextmenu", menu, true);
    };
}
