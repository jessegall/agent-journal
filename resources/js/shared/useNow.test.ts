// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { defineComponent, h, nextTick } from "vue";
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import { useNow } from "./useNow";

const Row = defineComponent({
    setup() {
        const now = useNow();

        return () => h("span", now.value.toISOString());
    },
});

beforeEach(() => {
    vi.useFakeTimers();
    vi.setSystemTime("2026-12-28T10:00:00Z");
});

afterEach(() => vi.useRealTimers());

it("keeps the time of every place with one clock, which stops with the last of them", async () => {
    const started = vi.spyOn(window, "setInterval");
    const stopped = vi.spyOn(window, "clearInterval");
    const rows = [mount(Row), mount(Row), mount(Row)];

    vi.advanceTimersByTime(30_000);
    await nextTick();

    expect(rows.map((row) => row.text())).toEqual(Array(3).fill("2026-12-28T10:00:30.000Z"));

    vi.advanceTimersByTime(12_000);

    const late = mount(Row);

    expect(late.text(), "A place that comes later starts at the time of now.").toBe("2026-12-28T10:00:42.000Z");
    expect(started).toHaveBeenCalledOnce();

    rows.forEach((row) => row.unmount());

    expect(stopped).not.toHaveBeenCalled();

    late.unmount();

    expect(stopped).toHaveBeenCalledOnce();
});
