// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { h } from "vue";
import Tab from "@components/tabs/Tab.vue";
import Tabs from "@components/tabs/Tabs.vue";
import { LONG_PRESS_MILLISECONDS } from "@shared/longPress";

vi.mock("@shared/translate", () => ({
    translate: (key: string, values: Record<string, unknown> = {}) => `${key} ${Object.values(values).join(" ")}`,
}));

/** Three tabs of 100 px with a gap of 2 px in a bar 400 px wide: the first pinned when asked. */
function mountBar(isFirstPinned = false) {
    const picked: string[] = [];
    const view = mount(
        {
            render: () =>
                h("div", { "data-bar": "" }, [
                    h(
                        Tabs,
                        {
                            modelValue: "one",
                            variant: "bare",
                            hasPanels: false,
                            reorderable: true,
                            "onUpdate:modelValue": (key: string) => picked.push(key),
                        },
                        {
                            tabs: () =>
                                ["one", "two", "three"].map((key) =>
                                    h(Tab, {
                                        key,
                                        bare: true,
                                        pill: true,
                                        closable: true,
                                        pinned: isFirstPinned && key === "one",
                                        value: key,
                                        label: key,
                                    }),
                                ),
                        },
                    ),
                ]),
        },
        { attachTo: document.body },
    );
    const bar = view.findComponent(Tabs);
    const tab = (key: string) => view.get(`[data-tab-key="${key}"]`).element as HTMLElement;

    return { view, bar, tab, picked };
}

function pointer(type: string, target: EventTarget, x: number, more: PointerEventInit = {}): void {
    const given = { bubbles: true, cancelable: true, button: 0, pointerId: 1, clientX: x, clientY: 10, ...more };

    target.dispatchEvent(new PointerEvent(type, given));
}

function drag(tab: HTMLElement, from: number, to: number): void {
    pointer("pointerdown", tab, from);
    pointer("pointermove", window, to);
}

beforeEach(() => {
    vi.spyOn(HTMLElement.prototype, "getBoundingClientRect").mockImplementation(function (this: HTMLElement) {
        const index = ["one", "two", "three"].indexOf(this.dataset.tabKey ?? "");
        const left = index === -1 ? 0 : index * 102;
        const width = index === -1 ? 400 : 100;

        return { left, width, right: left + width, top: 0, bottom: 28 } as DOMRect;
    });
});

afterEach(async () => {
    pointer("pointercancel", window, 0);
    vi.useRealTimers();
    // What swallows the click after a drag leaves at the next turn.
    await new Promise((resolve) => setTimeout(resolve));
    vi.restoreAllMocks();
    document.body.innerHTML = "";
});

describe("Dragging a tab", () => {
    it("moves the tab with the pointer and slides the others aside to leave its place open", () => {
        const { tab } = mountBar();

        drag(tab("one"), 50, 200);

        expect(tab("one").style.transform).toBe("translateX(150px)");

        pointer("pointermove", window, 900);

        // It stays on the list, behind which it would be clipped.
        expect(tab("one").style.transform).toBe("translateX(204px)");
        pointer("pointermove", window, 200);
        expect(tab("one").dataset.tabLifted).toBe("");
        expect(tab("two").style.transform).toBe("translateX(-102px)");
        expect(tab("three").style.transform).toBe("");
    });

    it.each([
        ["before the first", "three", 250, 2, "one"],
        ["behind the last", "one", 50, 390, null],
        ["in a gap", "one", 50, 203, "three"],
    ])("lands where its place stood open when let go %s", (_, key, from, to, before) => {
        const { bar, tab } = mountBar();

        drag(tab(key), from, to);
        pointer("pointerup", window, to);

        expect(bar.emitted("move")).toEqual([[key, before]]);
        expect(tab(key).style.transform).toBe("");
    });

    it("sends nothing when let go outside the bar", () => {
        const { bar, tab } = mountBar();

        drag(tab("one"), 50, 300);
        pointer("pointerup", window, 300, { clientY: 200 });

        expect(bar.emitted("move")).toBeUndefined();
        expect(tab("two").style.transform).toBe("");
    });

    it("sends nothing after Escape", () => {
        const { bar, tab } = mountBar();

        drag(tab("one"), 50, 300);
        window.dispatchEvent(new KeyboardEvent("keydown", { key: "Escape", cancelable: true }));
        pointer("pointerup", window, 300);

        expect(bar.emitted("move")).toBeUndefined();
        expect(tab("one").style.transform).toBe("");
    });

    it("chooses a tab that is pressed without moving, and not one that was dragged", () => {
        const { tab, picked } = mountBar();
        const button = (key: string) => tab(key).querySelector<HTMLElement>('[role="tab"]') as HTMLElement;

        pointer("pointerdown", button("two"), 150);
        pointer("pointerup", window, 151);
        button("two").click();
        drag(button("three"), 250, 100);
        pointer("pointerup", window, 100);
        button("three").click();

        expect(picked).toEqual(["two"]);
    });

    it("does not drag by the close button", () => {
        const { tab } = mountBar();

        drag(tab("one").querySelector("button") as HTMLElement, 90, 300);

        expect(tab("one").style.transform).toBe("");
    });

    it("keeps a pinned tab among the pinned ones and the others behind it", () => {
        const { bar, tab } = mountBar(true);

        drag(tab("three"), 250, 0);
        pointer("pointerup", window, 0);

        expect(bar.emitted("move")).toEqual([["three", "two"]]);

        drag(tab("one"), 50, 350);

        expect(tab("one").style.transform).toBe("translateX(0px)");
    });

    it("moves with Ctrl+Shift+Page Up and Page Down and says the new place", async () => {
        const { view, bar, tab } = mountBar();
        const second = tab("two").querySelector<HTMLElement>('[role="tab"]') as HTMLElement;
        const press = (key: string) =>
            second.dispatchEvent(new KeyboardEvent("keydown", { key, ctrlKey: true, shiftKey: true, bubbles: true }));

        press("PageUp");
        press("PageDown");
        await view.vm.$nextTick();

        expect(bar.emitted("move")).toEqual([
            ["two", "one"],
            ["two", null],
        ]);
        expect(view.get("[aria-live]").text()).toBe("core.frontend.tabs.moved two 3 3");
    });

    it("lifts a tab after a long press of a finger, and lets a swipe scroll", () => {
        vi.useFakeTimers();
        const { bar, tab } = mountBar();
        const touch = { pointerType: "touch" };

        pointer("pointerdown", tab("one"), 50, touch);
        pointer("pointermove", window, 200, touch);
        vi.advanceTimersByTime(LONG_PRESS_MILLISECONDS);

        expect(tab("one").style.transform).toBe("");

        pointer("pointerdown", tab("one"), 50, touch);
        vi.advanceTimersByTime(LONG_PRESS_MILLISECONDS);
        pointer("pointermove", window, 200, touch);
        pointer("pointerup", window, 200, touch);

        expect(bar.emitted("move")).toEqual([["one", "three"]]);
    });
});
