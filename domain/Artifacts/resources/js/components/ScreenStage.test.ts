// @vitest-environment happy-dom
import { mount, type VueWrapper } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import { h, nextTick } from "vue";

vi.mock("@inertiajs/vue3", () => ({ Link: { template: "<a><slot /></a>" } }));

const { default: ScreenStage } = await import("./ScreenStage.vue");

let shown: VueWrapper | undefined;

function mounted() {
    shown = mount(ScreenStage, {
        attachTo: document.body,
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
});
