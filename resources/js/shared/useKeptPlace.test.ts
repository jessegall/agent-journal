// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { defineComponent, h, nextTick, ref } from "vue";
import { describe, expect, it, vi } from "vitest";
import { useKeptPlace } from "./useKeptPlace";

const ROW_HEIGHT = 100;
const VIEW_HEIGHT = 250;

/** A list of rows of one height, laid out by hand, as the test page has no layout. */
function mountRows(keys: string[], isFollowing = false) {
    const rows = ref(keys);
    const list = ref<HTMLElement | null>(null);
    const page = mount(
        defineComponent({
            setup() {
                useKeptPlace(list, {
                    rows: "[data-row]",
                    content: () => rows.value,
                    firstKey: () => rows.value[0],
                    isFollowing: ref(isFollowing),
                });

                return () =>
                    h(
                        "div",
                        { ref: list },
                        rows.value.map((key) => h("p", { key, "data-row": key })),
                    );
            },
        }),
    );
    const element = page.element as HTMLElement;

    Object.defineProperty(element, "scrollHeight", { get: () => element.children.length * ROW_HEIGHT });
    element.getBoundingClientRect = () => new DOMRect(0, 0, 100, VIEW_HEIGHT);
    element.scrollTo = (place?: ScrollToOptions | number) => {
        if (typeof place === "object") element.scrollTop = place.top ?? 0;
    };
    HTMLParagraphElement.prototype.getBoundingClientRect = function (this: HTMLElement) {
        const index = [...element.children].indexOf(this);

        return new DOMRect(0, index * ROW_HEIGHT - element.scrollTop, 100, ROW_HEIGHT);
    };

    return { rows, element };
}

describe("useKeptPlace", () => {
    it("holds the first row in view that is still there when the row above it is drawn anew", async () => {
        const { rows, element } = mountRows(["c", "d", "e", "f"]);

        rows.value = ["a", "b", "c again", "d", "e", "f"];
        await nextTick();

        expect(element.scrollTop).toBe(2 * ROW_HEIGHT);
    });

    it("keeps the distance to the bottom when every row in view is drawn anew", async () => {
        const { rows, element } = mountRows(["c"]);

        rows.value = ["a", "b", "c again"];
        await nextTick();

        expect(element.scrollTop).toBe(2 * ROW_HEIGHT);
    });

    it("leaves the place alone when rows come in below, and when the list follows its bottom", async () => {
        const reading = mountRows(["a", "b", "c"]);

        reading.rows.value = ["a", "b", "c", "d"];
        await nextTick();

        expect(reading.element.scrollTop).toBe(0);

        const following = mountRows(["b", "c"], true);

        following.rows.value = ["a", "b", "c"];
        await nextTick();

        expect(following.element.scrollTop).toBe(0);
    });

    it("holds what is read when something above the list pushes it down", () => {
        let resize = (): void => undefined;

        vi.stubGlobal(
            "ResizeObserver",
            class {
                constructor(callback: () => void) {
                    resize = callback;
                }

                observe(): void {}

                disconnect(): void {}
            },
        );

        const { element } = mountRows(["a", "b", "c", "d"]);

        element.scrollTop = ROW_HEIGHT;
        resize();
        element.getBoundingClientRect = () => new DOMRect(0, 28, 100, VIEW_HEIGHT - 28);
        resize();

        expect(element.scrollTop).toBe(ROW_HEIGHT + 28);

        vi.unstubAllGlobals();
    });

    it("holds what is read when the list gets narrower and its text runs over more lines", async () => {
        let resize = (): void => undefined;

        vi.stubGlobal(
            "ResizeObserver",
            class {
                constructor(callback: () => void) {
                    resize = callback;
                }

                observe(): void {}

                disconnect(): void {}
            },
        );

        const { element } = mountRows(["a", "b", "c", "d"]);

        await nextTick();
        element.scrollTop = 2 * ROW_HEIGHT;
        element.dispatchEvent(new Event("scroll"));
        Object.defineProperty(element, "clientWidth", { value: 60 });
        HTMLParagraphElement.prototype.getBoundingClientRect = function (this: HTMLElement) {
            const index = [...element.children].indexOf(this);

            return new DOMRect(0, index * 2 * ROW_HEIGHT - element.scrollTop, 60, 2 * ROW_HEIGHT);
        };
        resize();

        expect(element.scrollTop).toBe(2 * 2 * ROW_HEIGHT);

        vi.unstubAllGlobals();
    });
});
