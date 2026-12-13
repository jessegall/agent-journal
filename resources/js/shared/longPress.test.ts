// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { LONG_PRESS_MILLISECONDS, listenForLongPress, type LongPress } from "./longPress";

let pressed: ReturnType<typeof vi.fn<(press: LongPress) => void>>;
let stopListening: () => void;
let row: HTMLElement;

/** A pointer event of a finger at the point. */
function touch(type: string, x = 10, y = 10, pointerId = 1): PointerEvent {
    return new PointerEvent(type, {
        bubbles: true,
        cancelable: true,
        pointerType: "touch",
        clientX: x,
        clientY: y,
        pointerId,
    });
}

beforeEach(() => {
    vi.useFakeTimers();
    document.body.innerHTML = '<div class="row"><span class="space"></span></div>';
    row = document.querySelector(".space")!;
    pressed = vi.fn<(press: LongPress) => void>();
    stopListening = listenForLongPress(() => true, pressed);
});

afterEach(() => {
    stopListening();
    vi.useRealTimers();
    document.body.innerHTML = "";
});

describe("a long press", () => {
    it("opens after half a second held still, and swallows the click and the touch menu after it", () => {
        row.dispatchEvent(touch("pointerdown"));
        vi.advanceTimersByTime(LONG_PRESS_MILLISECONDS);

        const click = new MouseEvent("click", { bubbles: true, cancelable: true });
        const menu = new MouseEvent("contextmenu", { bubbles: true, cancelable: true });
        row.dispatchEvent(touch("pointerup"));
        row.dispatchEvent(menu);
        row.dispatchEvent(click);

        expect(pressed).toHaveBeenCalledWith({ element: row, left: 10, top: 10 });
        expect(click.defaultPrevented).toBe(true);
        expect(menu.defaultPrevented).toBe(true);
    });

    it.each([
        ["a move", () => row.dispatchEvent(touch("pointermove", 40, 10))],
        ["a scroll", () => document.dispatchEvent(new Event("scroll"))],
        ["a cancel", () => row.dispatchEvent(touch("pointercancel"))],
        ["a second finger", () => row.dispatchEvent(touch("pointerdown", 30, 30, 2))],
        ["an early release", () => row.dispatchEvent(touch("pointerup"))],
    ])("opens nothing after %s", (_name, interrupt) => {
        row.dispatchEvent(touch("pointerdown"));
        interrupt();
        vi.advanceTimersByTime(LONG_PRESS_MILLISECONDS);

        expect(pressed).not.toHaveBeenCalled();
    });

    it("leaves a click without a long press alone", () => {
        const click = new MouseEvent("click", { bubbles: true, cancelable: true });
        row.dispatchEvent(touch("pointerdown"));
        row.dispatchEvent(touch("pointerup"));
        row.dispatchEvent(click);

        expect(click.defaultPrevented).toBe(false);
    });
});
