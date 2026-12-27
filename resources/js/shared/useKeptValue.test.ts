// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import type { ShallowRef } from "vue";
import { useKeptValue } from "./useKeptValue";

function drawWindow() {
    let names!: ShallowRef<string[]>;

    const view = mount({
        setup: () => {
            names = useKeptValue<string[]>("names", []);

            return () => null;
        },
    });

    return { view, names };
}

beforeEach(() => {
    vi.useFakeTimers();
});

afterEach(() => {
    vi.runAllTimers();
    vi.useRealTimers();
});

it("keeps the value while the same window is drawn in another place, before or after the first one goes", () => {
    const first = drawWindow();

    first.names.value = ["Ada"];

    const second = drawWindow();

    first.view.unmount();
    vi.runAllTimers();

    expect(second.names.value).toEqual(["Ada"]);

    second.view.unmount();

    const third = drawWindow();

    vi.runAllTimers();

    expect(third.names.value).toEqual(["Ada"]);

    third.view.unmount();
});

it("starts anew in a window that was closed", () => {
    const first = drawWindow();

    first.names.value = ["Ada"];
    first.view.unmount();
    vi.runAllTimers();

    const second = drawWindow();

    expect(second.names.value).toEqual([]);

    second.view.unmount();
});
