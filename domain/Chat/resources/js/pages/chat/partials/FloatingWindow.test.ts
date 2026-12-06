// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import type { VueWrapper } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it } from "vitest";
import FloatingWindow from "./FloatingWindow.vue";
import type { WindowFrame } from "./FloatingWindow.vue";

function mountWindow(frame: WindowFrame) {
    let target: VueWrapper<InstanceType<typeof FloatingWindow>> | undefined;
    const mounted = mount(FloatingWindow, {
        attachTo: document.body,
        props: {
            label: "Run 4",
            frame,
            "onUpdate:frame": (next: WindowFrame): void => {
                void target?.setProps({ frame: next });
            },
        },
        slots: { default: '<header data-window-handle><button type="button">Dock</button><span>Run 4</span></header><p>Output</p>' },
    });

    target = mounted;

    return mounted;
}

let floating: ReturnType<typeof mountWindow>;

function windowElement(): HTMLElement {
    return document.querySelector("[data-floating-window]") as HTMLElement;
}

function press(target: Element, x: number, y: number): void {
    target.dispatchEvent(new PointerEvent("pointerdown", { bubbles: true, button: 0, clientX: x, clientY: y, pointerId: 1 }));
}

function drag(x: number, y: number): void {
    windowElement().dispatchEvent(new PointerEvent("pointermove", { bubbles: true, clientX: x, clientY: y, pointerId: 1 }));
    windowElement().dispatchEvent(new PointerEvent("pointerup", { bubbles: true, clientX: x, clientY: y, pointerId: 1 }));
}

function lastFrame(): WindowFrame {
    const frames = floating.emitted<[WindowFrame]>("update:frame") ?? [];

    return frames[frames.length - 1][0];
}

describe("FloatingWindow", () => {
    beforeEach(() => {
        window.innerWidth = 1200;
        window.innerHeight = 800;
        floating = mountWindow({ left: 100, top: 100, width: 400, height: 300 });
    });

    afterEach(() => floating.unmount());

    it("is a labelled window over the page holding its content", () => {
        expect(windowElement().getAttribute("aria-label")).toBe("Run 4");
        expect(windowElement().textContent).toContain("Output");
    });

    it("moves when its handle is dragged", async () => {
        press(document.querySelector("[data-window-handle] span") as Element, 150, 110);
        drag(250, 160);
        await floating.vm.$nextTick();

        expect(lastFrame()).toEqual({ left: 200, top: 150, width: 400, height: 300 });
    });

    it("does not move when a control in its handle is pressed or its body is dragged", async () => {
        press(document.querySelector("[data-window-handle] button") as Element, 150, 110);
        drag(250, 160);
        press(document.querySelector("p") as Element, 150, 200);
        drag(250, 260);
        await floating.vm.$nextTick();

        expect(lastFrame()).toEqual({ left: 100, top: 100, width: 400, height: 300 });
    });

    it("resizes from its corner, never below its smallest size", async () => {
        press(document.querySelector("[data-window-resize]") as Element, 500, 400);
        drag(600, 450);
        await floating.vm.$nextTick();

        expect(lastFrame()).toEqual({ left: 100, top: 100, width: 500, height: 350 });

        press(document.querySelector("[data-window-resize]") as Element, 600, 450);
        drag(100, 100);
        await floating.vm.$nextTick();

        expect(lastFrame()).toEqual({ left: 100, top: 100, width: 280, height: 160 });
    });

    it("stays inside the viewport when dragged past its edge", async () => {
        press(document.querySelector("[data-window-handle] span") as Element, 150, 110);
        drag(2000, -500);
        await floating.vm.$nextTick();

        expect(lastFrame()).toEqual({ left: 800, top: 0, width: 400, height: 300 });
    });
});
