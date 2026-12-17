// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, expect, it, vi } from "vitest";
import { defineComponent, h, nextTick, provide, ref } from "vue";
import SettledContent from "./SettledContent.vue";
import { easedHeightSettlesKey } from "./easedHeight";

const settles = ref(0);

const InsideEasedHeight = defineComponent({
    setup() {
        provide(easedHeightSettlesKey, settles);

        return () => h(SettledContent, () => "Loaded");
    },
});

afterEach(() => {
    vi.useRealTimers();
    settles.value = 0;
});

it("stays hidden while the height eases, and shows once the easing ends", async () => {
    const view = mount(InsideEasedHeight);

    expect(view.get("[data-settled-content]").classes()).toContain("opacity-0");

    settles.value += 1;
    await nextTick();

    expect(view.get("[data-settled-content]").classes()).toContain("opacity-100");
});

it("shows after the easing's length when the height does not change", async () => {
    vi.useFakeTimers();
    const view = mount(InsideEasedHeight);

    vi.advanceTimersByTime(300);
    await nextTick();

    expect(view.get("[data-settled-content]").attributes("data-settled")).toBe("true");
});

it("shows at once outside an eased height", async () => {
    const view = mount(SettledContent, { slots: { default: "Loaded" } });
    await nextTick();

    expect(view.get("[data-settled-content]").attributes("data-settled")).toBe("true");
});
