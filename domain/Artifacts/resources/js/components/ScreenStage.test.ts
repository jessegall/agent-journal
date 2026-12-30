// @vitest-environment happy-dom
import { mount, type VueWrapper } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import { h, nextTick } from "vue";

vi.mock("@inertiajs/vue3", () => ({ Link: { template: "<a><slot /></a>" }, usePage: () => ({ props: {} }) }));

const { default: ScreenStage } = await import("./ScreenStage.vue");

let shown: VueWrapper | undefined;

function mounted(isPaged = false) {
    shown = mount(ScreenStage, {
        attachTo: document.body,
        props: { isPaged },
        slots: {
            default: ({ isFull }: { isFull: boolean }) => h("iframe", { sandbox: "", "data-full": String(isFull) }),
        },
    });

    return shown;
}

function stage(wrapper: VueWrapper): HTMLElement {
    return wrapper.get("[data-screen-stage]").element as HTMLElement;
}

async function enter(wrapper: VueWrapper): Promise<void> {
    (wrapper.vm as unknown as { enter: () => Promise<void> }).enter();
    await nextTick();
    await nextTick();
}

function pressEscape(): void {
    window.dispatchEvent(new KeyboardEvent("keydown", { key: "Escape" }));
}

function withFullScreenApi() {
    let element: Element | null = null;
    const change = (next: Element | null) => {
        element = next;
        document.dispatchEvent(new Event("fullscreenchange"));
    };
    const request = vi.fn(function (this: Element) {
        change(this);

        return Promise.resolve();
    });
    const exit = vi.fn(() => {
        change(null);

        return Promise.resolve();
    });
    Object.defineProperty(HTMLElement.prototype, "requestFullscreen", { configurable: true, value: request });
    Object.defineProperty(document, "exitFullscreen", { configurable: true, value: exit });
    Object.defineProperty(document, "fullscreenElement", { configurable: true, get: () => element });
    Object.defineProperty(document, "fullScreen", { configurable: true, get: () => element !== null });

    return { request, exit, escape: () => change(null) };
}

async function clickInFrame(frame: HTMLIFrameElement): Promise<void> {
    window.dispatchEvent(new Event("pointerdown"));
    frame.focus();
    window.dispatchEvent(new Event("blur"));
    await vi.runOnlyPendingTimersAsync();
}

function press(key: string): void {
    window.dispatchEvent(new KeyboardEvent("keydown", { key }));
}

describe("ScreenStage", () => {
    afterEach(() => {
        shown?.unmount();
        Reflect.deleteProperty(HTMLElement.prototype, "requestFullscreen");
        Reflect.deleteProperty(document, "exitFullscreen");
        Reflect.deleteProperty(document, "fullscreenElement");
        Reflect.deleteProperty(document, "fullScreen");
        document.body.innerHTML = "";
    });

    it("has no bar while it stands in the page", () => {
        expect(mounted().find("[data-full-screen-bar]").exists()).toBe(false);
    });

    it("gives its own container the whole screen and leaves the frame where it is", async () => {
        const api = withFullScreenApi();
        const wrapper = mounted();
        const frame = wrapper.get("iframe").element;

        await enter(wrapper);

        expect(api.request.mock.contexts).toEqual([stage(wrapper)]);
        expect(wrapper.find("[data-full-screen-bar]").exists()).toBe(true);
        expect(wrapper.get("iframe").element).toBe(frame);
        expect(frame.getAttribute("data-full")).toBe("true");

        await wrapper.get("[data-full-screen-exit]").trigger("click");

        expect(api.exit).toHaveBeenCalledOnce();
        expect(wrapper.find("[data-full-screen-bar]").exists()).toBe(false);
        expect(wrapper.get("iframe").element).toBe(frame);
    });

    it("is back in the page when the browser leaves full screen by itself", async () => {
        const api = withFullScreenApi();
        const wrapper = mounted();
        await enter(wrapper);

        api.escape();
        await nextTick();

        expect(wrapper.find("[data-full-screen-bar]").exists()).toBe(false);
    });

    it("covers the window where the browser has no full screen, and leaves by its button or Escape", async () => {
        const wrapper = mounted();
        const frame = wrapper.get("iframe").element;

        await enter(wrapper);

        expect(stage(wrapper).classList.contains("fixed")).toBe(true);
        expect(stage(wrapper).classList.contains("inset-0")).toBe(true);
        expect(wrapper.get("iframe").element).toBe(frame);

        await wrapper.get("[data-full-screen-exit]").trigger("click");

        expect(stage(wrapper).classList.contains("fixed")).toBe(false);

        await enter(wrapper);
        pressEscape();
        await nextTick();

        expect(stage(wrapper).classList.contains("fixed")).toBe(false);
    });

    it("covers the window when the browser refuses full screen", async () => {
        withFullScreenApi().request.mockImplementation(() => Promise.reject(new Error("refused")));
        const wrapper = mounted();

        await enter(wrapper);

        expect(stage(wrapper).classList.contains("fixed")).toBe(true);
    });

    describe("after a click in the frame", () => {
        afterEach(() => {
            vi.useRealTimers();
        });

        function framed(isPaged: boolean) {
            vi.useFakeTimers();
            const wrapper = mounted(isPaged);

            return { wrapper, frame: wrapper.get("iframe").element };
        }

        it("takes the keyboard back where there are screens to flip to", async () => {
            const { frame } = framed(true);

            await clickInFrame(frame);

            expect(document.activeElement).toBe(document.body);
        });

        it("takes the keyboard back in full screen, so Escape leaves it", async () => {
            const { wrapper, frame } = framed(false);
            await enter(wrapper);

            await clickInFrame(frame);
            pressEscape();
            await nextTick();

            expect(document.activeElement).toBe(document.body);
            expect(wrapper.find("[data-full-screen-bar]").exists()).toBe(false);
        });

        it("leaves the keyboard to a screen on its own, which its keys scroll", async () => {
            const { frame } = framed(false);

            await clickInFrame(frame);

            expect(document.activeElement).toBe(frame);
        });

        it("gives the frame the keyboard for a moment while Cmd or Ctrl is down, to copy what is selected", async () => {
            const { frame } = framed(true);
            await clickInFrame(frame);

            press("Meta");
            window.dispatchEvent(new Event("blur"));
            await vi.advanceTimersByTimeAsync(500);

            expect(document.activeElement).toBe(frame);

            await vi.advanceTimersByTimeAsync(500);

            expect(document.activeElement).toBe(document.body);
        });

        it("keeps Cmd and Ctrl on the page after a click elsewhere on it", async () => {
            const { frame } = framed(true);
            await clickInFrame(frame);

            window.dispatchEvent(new Event("pointerdown"));
            press("Control");

            expect(document.activeElement).toBe(document.body);
        });
    });
});
