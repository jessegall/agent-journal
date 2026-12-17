// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, expect, it, vi } from "vitest";
import { nextTick } from "vue";
import EasedHeight from "./EasedHeight.vue";

let measured: () => void = () => undefined;

vi.stubGlobal(
    "ResizeObserver",
    class {
        constructor(callback: () => void) {
            measured = callback;
        }

        observe(): void {}

        disconnect(): void {}
    },
);

afterEach(() => {
    measured = () => undefined;
});

it("takes the height of its content each time the content changes it", async () => {
    const view = mount(EasedHeight, { slots: { default: "<p>Loaded</p>" } });
    const content = view.get("[data-eased-height] > div").element as HTMLElement;

    expect(view.get("[data-eased-height]").attributes("style")).toBeUndefined();

    Object.defineProperty(content, "offsetHeight", { configurable: true, value: 120 });
    measured();
    await nextTick();

    expect(view.get("[data-eased-height]").attributes("style")).toContain("height: 120px");

    Object.defineProperty(content, "offsetHeight", { configurable: true, value: 48 });
    measured();
    await nextTick();

    expect(view.get("[data-eased-height]").attributes("style")).toContain("height: 48px");
});
