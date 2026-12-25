// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import type { VueWrapper } from "@vue/test-utils";
import { defineComponent, h, ref } from "vue";
import Popover from "@components/menu/Popover.vue";

const mounted: VueWrapper[] = [];

/** A trigger button with its popover, as a dropdown uses the kit surface. */
function harness(props: Record<string, unknown> = {}) {
    const open = ref(false);
    const outside = document.createElement("div");
    document.body.append(outside);

    const wrapper = mount(
        defineComponent({
            setup: () => () =>
                h(
                    Popover,
                    {
                        open: open.value,
                        label: "Choices",
                        "onUpdate:open": (value: boolean) => (open.value = value),
                        ...props,
                    },
                    {
                        trigger: ({ toggle }: { toggle: () => void }) => h("button", { onClick: toggle }, "Open"),
                        default: () => h("p", "Inside"),
                    },
                ),
        }),
        { attachTo: document.body },
    );

    mounted.push(wrapper);

    return { open, outside, wrapper, button: wrapper.get("button") };
}

async function settle(): Promise<void> {
    await new Promise((resolve) => setTimeout(resolve));
}

afterEach(() => {
    mounted.splice(0).forEach((wrapper) => wrapper.unmount());
    document.body.innerHTML = "";
});

describe("Popover", () => {
    it("opens and closes from the button in its trigger slot", async () => {
        const { open, button } = harness();

        await button.trigger("click");
        expect(open.value).toBe(true);

        await button.trigger("click");
        expect(open.value).toBe(false);
    });

    it("closes once the page goes to another address, and stays at a read of the same one", async () => {
        const { open, button } = harness();
        await button.trigger("click");
        await settle();

        document.dispatchEvent(new CustomEvent("inertia:navigate"));
        expect(open.value).toBe(true);

        window.history.pushState({}, "", "/chats/one/processes");
        document.dispatchEvent(new CustomEvent("inertia:navigate"));
        expect(open.value).toBe(false);

        window.history.pushState({}, "", "/");
    });

    it("closes on a press outside but not on a press inside or on its trigger", async () => {
        const { open, outside, wrapper, button } = harness();
        await button.trigger("click");
        await settle();

        wrapper.get("p").element.dispatchEvent(new PointerEvent("pointerdown", { bubbles: true }));
        button.element.dispatchEvent(new PointerEvent("pointerdown", { bubbles: true }));
        expect(open.value).toBe(true);

        outside.dispatchEvent(new PointerEvent("pointerdown", { bubbles: true }));
        expect(open.value).toBe(false);
    });

    it("closes on Escape and gives the focus back to its trigger", async () => {
        const { open, wrapper, button } = harness();
        await button.trigger("click");
        await settle();

        await wrapper.get('[role="dialog"]').trigger("keydown", { key: "Escape" });

        expect(open.value).toBe(false);
        expect(document.activeElement).toBe(button.element);
    });

    it("takes the focus into its panel, unless it keeps the focus where it was", async () => {
        const first = harness();
        await first.button.trigger("click");
        await settle();
        expect(document.activeElement).toBe(first.wrapper.get('[role="dialog"]').element);
        first.wrapper.unmount();
        mounted.splice(mounted.indexOf(first.wrapper), 1);

        const second = harness({ keepsFocus: true });
        second.button.element.focus();
        await second.button.trigger("click");
        await settle();
        expect(document.activeElement).toBe(second.button.element);
        expect(second.wrapper.find('[role="dialog"]').exists()).toBe(false);
    });

    it("closes only the newest of two open popovers on Escape", async () => {
        const outer = harness();
        await outer.button.trigger("click");
        const inner = harness();
        await inner.button.trigger("click");
        await settle();

        window.dispatchEvent(new KeyboardEvent("keydown", { key: "Escape" }));

        expect(inner.open.value).toBe(false);
        expect(outer.open.value).toBe(true);
    });

    it("opens fixed to the window beside its trigger and stays inside it near the edge", async () => {
        const { wrapper, button } = harness();
        button.element.getBoundingClientRect = () => new DOMRect(window.innerWidth - 10, 0, 10, 10);
        await button.trigger("click");
        await settle();

        const panel = wrapper.get('[role="dialog"][aria-label="Choices"]').element as HTMLElement;
        expect(panel.classList.contains("fixed")).toBe(true);
        expect(Number.parseFloat(panel.style.left)).toBeLessThanOrEqual(window.innerWidth);
        expect(panel.style.top).not.toBe("");
    });

    it("is placed again when what it holds grows past the edge of the window", async () => {
        const grown: (() => void)[] = [];
        vi.stubGlobal(
            "ResizeObserver",
            class {
                constructor(whenGrown: () => void) {
                    grown.push(whenGrown);
                }
                observe(): void {}
                disconnect(): void {}
            },
        );
        const { wrapper, button } = harness();
        button.element.getBoundingClientRect = () => new DOMRect(0, window.innerHeight - 40, 10, 10);
        await button.trigger("click");
        await settle();

        const panel = wrapper.get('[role="dialog"]').element as HTMLElement;
        const before = Number.parseFloat(panel.style.top);
        Object.defineProperty(panel, "offsetHeight", { value: 200 });
        grown.forEach((place) => place());
        await settle();

        expect(Number.parseFloat(panel.style.top)).toBeLessThan(before - 100);
        vi.unstubAllGlobals();
    });

    it("opens above its trigger when asked, fixed by its bottom edge", async () => {
        const { wrapper, button } = harness({ side: "above" });
        button.element.getBoundingClientRect = () => new DOMRect(20, 300, 40, 20);
        await button.trigger("click");
        await settle();

        const panel = wrapper.get('[role="dialog"]').element as HTMLElement;
        expect(panel.style.bottom).toBe(`${window.innerHeight - 300 + 4}px`);
        expect(panel.style.top).toBe("");
    });

    it("opens at a point and gives the focus back to the invoker", async () => {
        const invoker = document.createElement("button");
        document.body.append(invoker);
        const open = ref(true);
        const wrapper = mount(
            defineComponent({
                setup: () => () =>
                    h(
                        Popover,
                        {
                            open: open.value,
                            label: "Actions",
                            point: { x: 30, y: 40 },
                            invoker,
                            "onUpdate:open": (value: boolean) => (open.value = value),
                        },
                        () => h("p", "Inside"),
                    ),
            }),
            { attachTo: document.body },
        );
        mounted.push(wrapper);
        await settle();

        const panel = wrapper.get('[role="dialog"]').element as HTMLElement;
        expect(panel.style.left).toBe("30px");
        expect(panel.style.top).toBe("44px");

        await wrapper.get('[role="dialog"]').trigger("keydown", { key: "Escape" });

        expect(open.value).toBe(false);
        expect(document.activeElement).toBe(invoker);
    });

    it("closes when the page scrolls, if asked, but not when its own panel does", async () => {
        const { open, wrapper, button } = harness({ closesOnScroll: true });
        await button.trigger("click");
        await settle();

        wrapper.get("p").element.dispatchEvent(new Event("scroll"));
        expect(open.value).toBe(true);

        document.dispatchEvent(new Event("scroll"));
        expect(open.value).toBe(false);
    });

    it("stays open while a dialog that opened after it is pressed, and closes for one that stood there already", async () => {
        const dialog = () => {
            const element = document.createElement("div");
            element.dataset.dialogOverlay = "";
            document.body.append(element);

            return element;
        };
        const press = (element: Element) => element.dispatchEvent(new PointerEvent("pointerdown", { bubbles: true }));
        const escape = () => window.dispatchEvent(new KeyboardEvent("keydown", { key: "Escape", bubbles: true }));

        const below = dialog();
        const { open, button } = harness();

        await button.trigger("click");
        await settle();

        const question = dialog();
        press(question);
        escape();
        expect(open.value).toBe(true);

        question.remove();
        press(below);
        expect(open.value).toBe(false);
    });
});
