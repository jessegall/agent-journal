// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import { nextTick, ref } from "vue";
import { useKeptContent } from "./useKeptContent";

type Names = { names: string };

const content = ref<Names | undefined>();
const isOpen = ref(true);

function drawWindow() {
    let kept!: ReturnType<typeof useKeptContent<Names>>;

    const view = mount({
        setup: () => {
            kept = useKeptContent(
                "agents",
                () => content.value,
                () => isOpen.value,
            );

            return () => null;
        },
    });

    return { view, kept };
}

beforeEach(() => {
    vi.useFakeTimers();
    content.value = undefined;
    isOpen.value = true;
});

afterEach(() => {
    vi.runAllTimers();
    vi.useRealTimers();
});

it("shows the last content while the new one is on its way", async () => {
    const { view, kept } = drawWindow();

    expect([kept.shown.value, kept.isRefreshing.value]).toEqual([null, false]);

    content.value = { names: "Ada" };
    await nextTick();
    content.value = undefined;
    await nextTick();

    expect([kept.shown.value, kept.isRefreshing.value]).toEqual([{ names: "Ada" }, true]);

    content.value = { names: "Bo" };
    await nextTick();

    expect([kept.shown.value, kept.isRefreshing.value]).toEqual([{ names: "Bo" }, false]);
    view.unmount();
});

it("goes on with the last content in a window that a new page draws right after, and not much later", async () => {
    content.value = { names: "Ada" };
    drawWindow().view.unmount();
    content.value = undefined;

    const again = drawWindow();

    expect(again.kept.shown.value).toEqual({ names: "Ada" });

    again.view.unmount();
    vi.runAllTimers();

    expect(drawWindow().kept.shown.value).toBe(null);
});

it("starts empty after it was closed", async () => {
    content.value = { names: "Ada" };

    const { view, kept } = drawWindow();

    content.value = undefined;
    isOpen.value = false;
    await nextTick();
    isOpen.value = true;
    await nextTick();

    expect(kept.shown.value).toBe(null);
    view.unmount();
});
