// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { ScrollKeeper } from "./scrollKeeper";

const VIEW = 100;

let grown = (): void => undefined;
let frames: FrameRequestCallback[] = [];
let stop = (): void => undefined;

/** A part that scrolls, laid out by hand, as the test page has no layout. */
function part(content: number, attributes: string[] = []): HTMLElement & { content: number } {
    const element = document.createElement("div") as unknown as HTMLElement & { content: number };

    element.setAttribute("scroll-region", "");
    attributes.forEach((name) => element.setAttribute(name, ""));
    element.content = content;
    element.scrollTo = ((to: ScrollToOptions) => {
        element.scrollTop = Math.max(0, Math.min(to.top ?? 0, element.content - VIEW));
    }) as HTMLElement["scrollTo"];
    document.body.append(element);

    return element;
}

function drawFrames(): void {
    while (frames.length > 0) frames.shift()?.(0);
}

function loadAnew(places: number[]): ScrollKeeper {
    window.history.replaceState({ scrollRegions: places.map((top) => ({ top, left: 0 })) }, "");
    const keeper = new ScrollKeeper();

    stop = keeper.start();

    return keeper;
}

function draw(): void {
    document.dispatchEvent(new Event("inertia:navigate"));
    drawFrames();
}

function grow(element: HTMLElement & { content: number }, content: number): void {
    element.content = content;
    grown();
    drawFrames();
}

beforeEach(() => {
    frames = [];
    vi.stubGlobal("requestAnimationFrame", (callback: FrameRequestCallback) => frames.push(callback));
    vi.stubGlobal(
        "ResizeObserver",
        class {
            constructor(callback: () => void) {
                grown = callback;
            }

            observe(): void {}

            disconnect(): void {}
        },
    );
    vi.spyOn(window.performance, "getEntriesByType").mockReturnValue([
        { type: "reload" } as PerformanceNavigationTiming,
    ]);
});

afterEach(() => {
    stop();
    document.body.innerHTML = "";
    window.history.replaceState(null, "", "/");
    vi.restoreAllMocks();
    vi.unstubAllGlobals();
});

describe("a page loaded anew", () => {
    it("puts a part back to its place as it grows, in two steps", () => {
        loadAnew([150]);
        const element = part(100);

        draw();
        grow(element, 200);
        expect(element.scrollTop).toBe(100);

        grow(element, 500);
        expect(element.scrollTop).toBe(150);
    });

    it("keeps the browser from moving the place along until the person takes over", () => {
        loadAnew([150]);
        const element = part(500);

        draw();
        expect(element.style.overflowAnchor).toBe("none");

        window.dispatchEvent(new Event("pointerdown"));
        expect(element.style.overflowAnchor).toBe("");
    });

    it("keeps the wanted place in the history while the part is short", () => {
        loadAnew([150]);
        part(100);
        draw();

        window.history.replaceState({ scrollRegions: [{ top: 0, left: 0 }] }, "");

        expect(window.history.state.scrollRegions).toEqual([{ top: 150, left: 0 }]);
    });

    it("leaves a part alone once the person takes over", () => {
        loadAnew([150]);
        const element = part(100);

        draw();
        window.dispatchEvent(new Event("wheel"));
        grow(element, 500);
        window.history.replaceState({ scrollRegions: [{ top: 0, left: 0 }] }, "");

        expect(element.scrollTop).toBe(0);
        expect(window.history.state.scrollRegions).toEqual([{ top: 0, left: 0 }]);
    });

    it("lets go when the page goes to another address", () => {
        loadAnew([150]);
        const element = part(100);

        draw();
        window.history.pushState(null, "", "/elsewhere");
        grow(element, 500);

        expect(element.scrollTop).toBe(0);
    });

    it("holds nothing on a page opened the ordinary way", () => {
        vi.spyOn(window.performance, "getEntriesByType").mockReturnValue([
            { type: "navigate" } as PerformanceNavigationTiming,
        ]);
        loadAnew([150]);
        const element = part(500);

        draw();

        expect(element.scrollTop).toBe(0);
    });
});

describe("a step back through the history", () => {
    it("puts the part of the page come back to where it was, once that page is drawn", () => {
        vi.spyOn(window.performance, "getEntriesByType").mockReturnValue([
            { type: "navigate" } as PerformanceNavigationTiming,
        ]);
        loadAnew([]);
        const element = part(500);

        window.dispatchEvent(new PopStateEvent("popstate", { state: { scrollRegions: [{ top: 80, left: 0 }] } }));
        drawFrames();
        expect(element.scrollTop).toBe(0);

        draw();
        expect(element.scrollTop).toBe(80);
    });
});

describe("a part that stays from page to page", () => {
    it("is put back after a new page sent it to its start", () => {
        loadAnew([]);
        const menu = part(500, ["scroll-stays"]);

        menu.scrollTop = 120;
        document.dispatchEvent(new Event("inertia:beforeUpdate"));
        menu.scrollTop = 0;
        draw();

        expect(menu.scrollTop).toBe(120);
    });
});
