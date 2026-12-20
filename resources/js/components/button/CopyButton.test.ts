// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, expect, it, vi } from "vitest";
import CopyButton from "./CopyButton.vue";

afterEach(() => {
    vi.useRealTimers();
});

it("says Copied for two seconds, then Copy again", async () => {
    vi.useFakeTimers();
    Object.defineProperty(navigator, "clipboard", {
        value: { writeText: vi.fn().mockResolvedValue(undefined) },
        configurable: true,
    });

    const button = mount(CopyButton, { props: { text: "curl x | sh", copyLabel: "Copy", copiedLabel: "Copied" } });

    await button.trigger("click");
    await flushPromises();

    expect(button.text()).toBe("Copied");

    vi.advanceTimersByTime(2000);
    await button.vm.$nextTick();

    expect(button.text()).toBe("Copy");
});
