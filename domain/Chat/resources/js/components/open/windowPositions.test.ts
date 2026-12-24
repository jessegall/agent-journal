// @vitest-environment happy-dom
import { beforeEach, expect, it } from "vitest";
import { freePosition, rightOfTabs } from "./windowPositions";

beforeEach(() => {
    Object.assign(window, { innerWidth: 1360, innerHeight: 800 });
});

it("opens at the lower right, and the next one beside it", () => {
    const first = freePosition([]);

    expect(first).toEqual({ left: 944, top: 264, width: 400, height: 520 });
    expect(freePosition([first])).toEqual({ left: 528, top: 264, width: 400, height: 520 });
});

it("opens over the others when no place is free", () => {
    window.innerWidth = 800;

    const first = freePosition([]);

    expect(freePosition([first])).toEqual({ ...first, left: first.left - 24, top: first.top - 24 });
});

it("keeps the minimised chats beside a window that reaches the bottom, and at the edge of a full screen", () => {
    const first = freePosition([]);
    const second = freePosition([first]);

    expect(rightOfTabs(1, [])).toBe(16);
    expect(rightOfTabs(1, [{ ...first, top: 0 }])).toBe(16);
    expect(rightOfTabs(1, [second, first])).toBe(840);
    expect(rightOfTabs(3, [first, { ...second, left: 200, width: 700 }])).toBe(16);
});
