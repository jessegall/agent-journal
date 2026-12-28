// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { defineComponent, h, nextTick, ref } from "vue";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { useKeptPlace } from "./useKeptPlace";

const ROW_HEIGHT = 100;
const VIEW_HEIGHT = 250;

let resize = (): void => undefined;

/** A list of rows laid out by hand, as the test page has no layout. */
async function mountRows(keys: string[], follows = false) {
    const rows = ref(keys);
    const list = ref<HTMLElement | null>(null);
    const isFollowing = ref(follows);
    const heights: Record<string, number> = {};
    const page = mount(
        defineComponent({
            setup() {
                useKeptPlace(list, { rows: "[data-row]", content: () => rows.value, isFollowing });

                return () =>
                    h(
                        "div",
                        { ref: list },
                        rows.value.map((key) => h("p", { key, "data-row": key, id: `row-${key.slice(0, 1)}` })),
                    );
            },
        }),
        { attachTo: document.body },
    );
    const element = page.element as HTMLElement;
    const place = { top: 0 };
    const heightOf = (row: Element): number => heights[(row as HTMLElement).dataset.row ?? ""] ?? ROW_HEIGHT;
    const total = (parts: Element[]): number => parts.reduce((sum, row) => sum + heightOf(row), 0);

    Object.defineProperty(element, "scrollHeight", { get: () => total([...element.children]) });
    element.getBoundingClientRect = () => new DOMRect(0, place.top, 100, VIEW_HEIGHT);
    element.scrollTo = (to?: ScrollToOptions | number) => {
        if (typeof to === "object") element.scrollTop = to.top ?? 0;
    };
    HTMLParagraphElement.prototype.getBoundingClientRect = function (this: HTMLElement) {
        const parts = [...(this.parentElement?.children ?? [])];
        const above = total(parts.slice(0, parts.indexOf(this)));

        return new DOMRect(0, place.top + above - element.scrollTop, 100, heightOf(this));
    };

    function scrollTo(top: number): void {
        element.scrollTop = top;
        element.dispatchEvent(new Event("scroll"));
    }

    await nextTick();
    resize();

    return { rows, element, heights, place, isFollowing, scrollTo };
}

beforeEach(() => {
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
});

afterEach(() => {
    vi.unstubAllGlobals();
    document.body.replaceChildren();
});

describe("useKeptPlace", () => {
    it("holds the first row in view while older rows load above it, also when it is drawn anew", async () => {
        const { rows, element, scrollTo } = await mountRows(["c", "d", "e", "f"]);

        scrollTo(20);
        rows.value = ["a", "b", "c again", "d", "e", "f"];
        await nextTick();

        expect(element.scrollTop).toBe(2 * ROW_HEIGHT + 20);
    });

    it("keeps the distance to the bottom when nothing that was in view is left", async () => {
        const { rows, element, scrollTo } = await mountRows(["c"]);

        scrollTo(0);
        rows.value = ["a", "b", "x"];
        await nextTick();

        expect(element.scrollTop).toBe(2 * ROW_HEIGHT);
    });

    it("holds what is read when a row above it grows long after it came in", async () => {
        const { element, heights, scrollTo } = await mountRows(["a", "b", "c", "d", "e"]);

        scrollTo(ROW_HEIGHT);
        heights.a = ROW_HEIGHT + 21;
        resize();

        expect(element.scrollTop).toBe(ROW_HEIGHT + 21);
    });

    it("loses no change that comes in with the same frame as a scroll", async () => {
        const { element, heights, scrollTo } = await mountRows(["a", "b", "c", "d", "e"]);

        scrollTo(2 * ROW_HEIGHT);
        heights.a = ROW_HEIGHT + 40;
        scrollTo(2 * ROW_HEIGHT - 90);
        resize();

        expect(element.scrollTop).toBe(2 * ROW_HEIGHT - 90 + 40);
    });

    it("leaves the place alone when rows come in below, and when the list follows its bottom", async () => {
        const reading = await mountRows(["a", "b", "c", "d"]);

        reading.scrollTo(50);
        reading.rows.value = ["a", "b", "c", "d", "e"];
        await nextTick();

        expect(reading.element.scrollTop).toBe(50);

        const following = await mountRows(["b", "c"], true);

        following.rows.value = ["a", "b", "c"];
        await nextTick();

        expect(following.element.scrollTop).toBe(0);
    });

    it("holds its place from the moment the list stops following", async () => {
        const { element, heights, isFollowing } = await mountRows(["a", "b", "c", "d"], true);

        element.scrollTop = ROW_HEIGHT;
        resize();
        heights.a = ROW_HEIGHT + 13;
        isFollowing.value = false;

        expect(element.scrollTop).toBe(ROW_HEIGHT + 13);
    });

    it("holds what is read when something above the list pushes it down", async () => {
        const { element, place, scrollTo } = await mountRows(["a", "b", "c", "d"]);

        scrollTo(ROW_HEIGHT);
        place.top = 28;
        resize();

        expect(element.scrollTop).toBe(ROW_HEIGHT + 28);
    });

    it("holds what is read when the list gets narrower and its text runs over more lines", async () => {
        const { element, heights, scrollTo } = await mountRows(["a", "b", "c", "d"]);

        scrollTo(2 * ROW_HEIGHT);

        for (const key of ["a", "b", "c", "d"]) heights[key] = 2 * ROW_HEIGHT;

        resize();

        expect(element.scrollTop).toBe(2 * 2 * ROW_HEIGHT);
    });

    it("holds the part of a long row that starts in view, not the row itself", async () => {
        const { element, heights, scrollTo } = await mountRows(["a", "b"]);
        const row = element.children[0] as HTMLElement;
        const card = document.createElement("section");
        const text = document.createElement("section");
        let cardHeight = 300;

        heights.a = 900;
        row.append(card, text);
        card.getBoundingClientRect = () => new DOMRect(0, -element.scrollTop, 100, cardHeight);
        text.getBoundingClientRect = () => new DOMRect(0, cardHeight - element.scrollTop, 100, 600);
        scrollTo(200);
        cardHeight = 360;
        heights.a = 960;
        resize();

        expect(element.scrollTop).toBe(260);
    });

    it("measures only the rows near the view, however long the list is", async () => {
        const { scrollTo } = await mountRows(Array.from({ length: 200 }, (_, index) => `${index}`));
        const measured = vi.spyOn(HTMLParagraphElement.prototype, "getBoundingClientRect");

        scrollTo(100 * ROW_HEIGHT);

        expect(measured.mock.calls.length).toBeLessThan(60);
        measured.mockRestore();
    });
});
