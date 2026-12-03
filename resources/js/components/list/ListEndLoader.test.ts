// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import ListEndLoader from "@components/list/ListEndLoader.vue";

describe("ListEndLoader", () => {
    it("asks for the next page when it scrolls into view, and not while a page is read", () => {
        let seen: (entries: { isIntersecting: boolean }[]) => void = () => undefined;
        vi.stubGlobal("IntersectionObserver", class {
            constructor(callback: typeof seen) {
                seen = callback;
            }
            observe(): void {}
            disconnect(): void {}
        });

        const view = mount(ListEndLoader, { props: { isLoading: false } });
        seen([{ isIntersecting: true }]);
        expect(view.emitted("load")).toHaveLength(1);

        const reading = mount(ListEndLoader, { props: { isLoading: true } });
        seen([{ isIntersecting: true }]);
        expect(reading.emitted("load")).toBeUndefined();
        expect(reading.text()).toContain("Loading more");
        vi.unstubAllGlobals();
    });

    it("offers Load more for a list that does not scroll", async () => {
        const view = mount(ListEndLoader, { props: { isLoading: false } });

        await view.get("[data-list-end-load]").trigger("click");

        expect(view.emitted("load")).toHaveLength(1);
    });
});
