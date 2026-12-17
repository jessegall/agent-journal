// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, expect, it, vi } from "vitest";
import { defineComponent, h, nextTick, provide, ref } from "vue";
import SettledContent from "./SettledContent.vue";
import { easedHeightEasingKey } from "./easedHeight";

const isEasing = ref(false);

const InsideEasedHeight = defineComponent({
    setup() {
        provide(easedHeightEasingKey, isEasing);

        return () => h(SettledContent, () => "Loaded");
    },
});

afterEach(() => {
    vi.useRealTimers();
    isEasing.value = false;
});

it("stays hidden while the height eases to it, and shows once the easing ends", async () => {
    vi.useFakeTimers();
    const view = mount(InsideEasedHeight);
    isEasing.value = true;
    vi.advanceTimersToNextFrame();
    vi.advanceTimersToNextFrame();
    await nextTick();

    expect(view.get("[data-settled-content]").classes()).toContain("opacity-0");

    isEasing.value = false;
    await nextTick();
    vi.advanceTimersByTime(100);
    await nextTick();

    expect(view.get("[data-settled-content]").classes()).toContain("opacity-100");
});

it("shows a moment after the next frame when the height does not change", async () => {
    vi.useFakeTimers();
    const view = mount(InsideEasedHeight);

    vi.advanceTimersToNextFrame();
    vi.advanceTimersToNextFrame();
    vi.advanceTimersByTime(100);
    await nextTick();

    expect(view.get("[data-settled-content]").attributes("data-settled")).toBe("true");
});

it("shows at once outside an eased height", async () => {
    const view = mount(SettledContent, { slots: { default: "Loaded" } });
    await nextTick();

    expect(view.get("[data-settled-content]").attributes("data-settled")).toBe("true");
});
