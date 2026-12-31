import { onBeforeUnmount, onMounted, type Ref } from "vue";
import { LONG_PRESS_MILLISECONDS } from "@shared/longPress";
import { prefersReducedMotion } from "@shared/reducedMotion";

/** How far a held mouse or a lifted finger moves before the tab follows it. */
const DRAG_DISTANCE = 4;

/** How far a finger may move and still hold the tab rather than swipe the bar. */
const SWIPE_DISTANCE = 10;

/** How near an end of a scrolling list the pointer scrolls it, and by how much each frame. */
const EDGE_WIDTH = 32;
const SCROLL_STEP = 8;

/** A tab as it stood when the dragged one was lifted, measured from the start of the scrolled list. */
type Placed = { element: HTMLElement; key: string; left: number; width: number };

type Press = { element: HTMLElement; target: Element; pointerId: number; x: number; y: number; isTouch: boolean };

type Drag = {
    list: HTMLElement;
    /** The tabs the dragged one can stand between, itself among them: the pinned ones, or the others. */
    row: Placed[];
    from: number;
    to: number;
    scrolled: number;
};

/**
 * Lets the tabs below the root be dragged to another place in their row with a mouse, or with a finger after a long
 * press, and says which tab went before which. Pinned tabs stay among the pinned ones, and fixed ones stay put.
 */
export function useTabDrag(
    root: Readonly<Ref<HTMLElement | null>>,
    options: { isEnabled: () => boolean; move: (key: string, before: string | null) => void },
): { press: (event: PointerEvent) => void } {
    let pressed: Press | null = null;
    let drag: Drag | null = null;
    let isLifted = false;
    let pointerX = 0;
    let holdTimer: ReturnType<typeof setTimeout> | null = null;
    let frame: number | null = null;

    function press(event: PointerEvent): void {
        const target = event.target instanceof Element ? event.target : null;
        const element = target?.closest<HTMLElement>("[data-tab-draggable]");

        if (!options.isEnabled() || event.button !== 0 || pressed !== null) return;
        if (!target || !element || target.closest("[data-tab-close]")) return;

        const isTouch = event.pointerType === "touch";
        pressed = { element, target, pointerId: event.pointerId, x: event.clientX, y: event.clientY, isTouch };
        pointerX = event.clientX;

        if (isTouch) holdTimer = setTimeout(lift, LONG_PRESS_MILLISECONDS);

        window.addEventListener("pointermove", follow);
        window.addEventListener("pointerup", release);
        window.addEventListener("pointercancel", cancel);
        window.addEventListener("keydown", escape, true);
        window.addEventListener("contextmenu", holdBackMenu, true);
    }

    function follow(event: PointerEvent): void {
        if (pressed === null || event.pointerId !== pressed.pointerId) return;

        const distance = Math.hypot(event.clientX - pressed.x, event.clientY - pressed.y);
        pointerX = event.clientX;

        if (pressed.isTouch && !isLifted) {
            if (distance > SWIPE_DISTANCE) stop();

            return;
        }

        if (drag === null) {
            if (distance < DRAG_DISTANCE) return;

            start();
        }

        show(isInBar(event.clientX, event.clientY));
        scrollNearEdge();
    }

    function lift(): void {
        if (pressed === null) return;

        isLifted = true;
        pressed.element.dataset.tabLifted = "";
    }

    function start(): void {
        const { element } = pressed as Press;
        const list = element.closest<HTMLElement>('[role="tablist"]');

        if (list === null) return;

        lift();

        const tabs = [...list.querySelectorAll<HTMLElement>("[data-tab-draggable]")];
        const row = tabs
            .filter((tab) => tab.hasAttribute("data-tab-pinned") === element.hasAttribute("data-tab-pinned"))
            .map((tab) => placed(tab, list));
        const from = row.findIndex((tab) => tab.element === element);

        drag = { list, row, from, to: from, scrolled: list.scrollLeft };

        if (!prefersReducedMotion()) {
            for (const tab of row) {
                if (tab.element !== element) tab.element.style.transition = "transform 150ms ease";
            }
        }
    }

    function placed(element: HTMLElement, list: HTMLElement): Placed {
        const box = element.getBoundingClientRect();

        return { element, key: element.dataset.tabKey ?? "", left: box.left + list.scrollLeft, width: box.width };
    }

    /** Moves the dragged tab with the pointer and slides the others aside, leaving its place open. */
    function show(isOverBar: boolean): void {
        if (drag === null || pressed === null) return;

        const { row, from, list } = drag;
        const dragged = row[from];
        const moved = pointerX - pressed.x + list.scrollLeft - drag.scrolled;
        const offset = withinRow(moved, dragged);
        const middle = dragged.left + dragged.width / 2 + moved;
        const others = row.filter((tab) => tab !== dragged);

        drag.to = isOverBar ? others.filter((tab) => tab.left + tab.width / 2 < middle).length : from;
        dragged.element.style.transform = `translateX(${offset}px)`;

        const room = dragged.width + gapOf(row);

        row.forEach((tab, index) => {
            if (index === from) return;

            const slides = index > from && index <= (drag as Drag).to ? -room : 0;
            const makesRoom = index < from && index >= (drag as Drag).to ? room : slides;

            tab.element.style.transform = makesRoom === 0 ? "" : `translateX(${makesRoom}px)`;
        });
    }

    /** Keeps the dragged tab inside its row: past it, the list would clip it out of sight. */
    function withinRow(moved: number, dragged: Placed): number {
        const { row } = drag as Drag;
        const first = row[0];
        const last = row[row.length - 1];
        const least = first.left - dragged.left;
        const most = last.left + last.width - dragged.left - dragged.width;

        return Math.min(Math.max(moved, least), most);
    }

    function gapOf(row: Placed[]): number {
        return row.length < 2 ? 0 : Math.max(0, row[1].left - row[0].left - row[0].width);
    }

    /** Whether the point is over the bar that holds the tabs, its gaps and the room beside them included. */
    function isInBar(x: number, y: number): boolean {
        const bar = root.value?.parentElement ?? root.value;

        if (!bar) return false;

        const box = bar.getBoundingClientRect();

        return x >= box.left && x <= box.right && y >= box.top && y <= box.bottom;
    }

    function scrollNearEdge(): void {
        if (frame !== null || drag === null) return;

        const { list } = drag;
        const box = list.getBoundingClientRect();
        const isAtStart = pointerX < box.left + EDGE_WIDTH && list.scrollLeft > 0;
        const isAtEnd = pointerX > box.right - EDGE_WIDTH && list.scrollLeft + list.clientWidth < list.scrollWidth;

        if (!isAtStart && !isAtEnd) return;

        frame = requestAnimationFrame(() => {
            frame = null;
            list.scrollLeft += isAtStart ? -SCROLL_STEP : SCROLL_STEP;
            show(true);
            scrollNearEdge();
        });
    }

    function release(event: PointerEvent): void {
        if (pressed === null || event.pointerId !== pressed.pointerId) return;

        const { target, isTouch } = pressed;

        if (drag === null) {
            const isHeld = isTouch && isLifted;

            stop();

            // A finger that held a tab and did not move it asks for the tab's menu.
            if (isHeld) {
                swallowClick();
                target.dispatchEvent(
                    new MouseEvent("contextmenu", {
                        bubbles: true,
                        cancelable: true,
                        clientX: event.clientX,
                        clientY: event.clientY,
                    }),
                );
            }

            return;
        }

        pointerX = event.clientX;
        show(isInBar(event.clientX, event.clientY));

        const { row, from, to, list } = drag;
        const others = row.filter((tab) => tab !== row[from]);
        const key = row[from].key;
        const tabs = [...list.querySelectorAll<HTMLElement>("[data-tab-key]")];
        const after = tabs[tabs.indexOf(row[row.length - 1].element) + 1];
        const before = others[to]?.key ?? after?.dataset.tabKey ?? null;

        swallowClick();

        // The tabs are redrawn in their new order before the next frame, so nothing may ease back first.
        stop();

        if (to !== from) options.move(key, before);
    }

    function cancel(): void {
        stop();
    }

    function escape(event: KeyboardEvent): void {
        if (event.key !== "Escape" || (drag === null && !isLifted)) return;

        event.preventDefault();
        event.stopPropagation();
        stop();
        window.addEventListener("pointerup", swallowClick, { once: true });
    }

    /** A finger that rests on a tab lifts it, so the browser's own menu waits. */
    function holdBackMenu(event: MouseEvent): void {
        if (!pressed?.isTouch) return;

        event.preventDefault();
        event.stopPropagation();
    }

    /** Keeps the click that ends a drag from opening or choosing a tab. */
    function swallowClick(): void {
        const swallow = (event: MouseEvent): void => {
            event.preventDefault();
            event.stopPropagation();
        };

        window.addEventListener("click", swallow, true);
        setTimeout(() => window.removeEventListener("click", swallow, true));
    }

    function stop(): void {
        if (holdTimer !== null) clearTimeout(holdTimer);
        if (frame !== null) cancelAnimationFrame(frame);

        for (const tab of drag?.row ?? []) {
            tab.element.style.transition = "";
            tab.element.style.transform = "";
        }

        delete pressed?.element.dataset.tabLifted;
        pressed = null;
        drag = null;
        isLifted = false;
        holdTimer = null;
        frame = null;

        window.removeEventListener("pointermove", follow);
        window.removeEventListener("pointerup", release);
        window.removeEventListener("pointercancel", cancel);
        window.removeEventListener("keydown", escape, true);
        window.removeEventListener("contextmenu", holdBackMenu, true);
    }

    /** A lifted tab is carried by the finger, which then no longer scrolls the bar. */
    function holdStill(event: TouchEvent): void {
        if (isLifted) event.preventDefault();
    }

    onMounted(() => root.value?.addEventListener("touchmove", holdStill, { passive: false }));
    onBeforeUnmount(() => {
        root.value?.removeEventListener("touchmove", holdStill);
        stop();
    });

    return { press };
}
