// @vitest-environment happy-dom
import { enableAutoUnmount, mount } from "@vue/test-utils";
import { afterEach, expect, it, vi } from "vitest";
import PanelItemFocusDot from "./PanelItemFocusDot.vue";

enableAutoUnmount(afterEach);
afterEach(() => vi.useRealTimers());

function draw(isWorking: boolean) {
    return mount(PanelItemFocusDot, { props: { focus: { label: "In focus", isWorking, since: null } } });
}

it("stands still for a resting agent and says that the item is in focus", () => {
    const dot = draw(false);

    expect(dot.attributes("data-alive")).toBeUndefined();
    expect(dot.text()).toBe("In focus");
});

it("moves while the agent works and stands still three seconds after it stops", async () => {
    vi.useFakeTimers();
    const dot = draw(true);

    expect(dot.attributes("data-alive")).toBeDefined();

    await dot.setProps({ focus: { label: "In focus", isWorking: false, since: null } });
    vi.advanceTimersByTime(2999);
    await dot.vm.$nextTick();
    expect(dot.attributes("data-alive")).toBeDefined();

    vi.advanceTimersByTime(1);
    await dot.vm.$nextTick();
    expect(dot.attributes("data-alive")).toBeUndefined();
});
