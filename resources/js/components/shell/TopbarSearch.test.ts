// @vitest-environment happy-dom
import { mount, type VueWrapper } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";

const asked: Record<string, unknown>[] = [];

// The palette reads through Inertia's useHttp; this one records each search and never answers.
vi.mock("@inertiajs/vue3", () => ({
    router: { visit: vi.fn() },
    useHttp: (initial: Record<string, unknown>) => {
        const reading: Record<string, unknown> = {
            ...initial,
            transform: () => reading,
            cancel: () => undefined,
            get: (url: string, options: { headers?: Record<string, string> }) => {
                if (!url.includes("sources")) {
                    const words = decodeURIComponent(options.headers?.["X-Journal-Search-Words"] ?? "");
                    asked.push({ query: words, within: reading.within, limit: reading.limit, continuation: reading.continuation });
                }

                return new Promise(() => undefined);
            },
        };

        return reading;
    },
}));

vi.mock("@/composables/protectedView", () => ({
    onPurge: () => () => undefined,
}));

import { shell } from "@shared/testing/shellTesting";

const { default: TopbarSearch } = await import("./TopbarSearch.vue");
const { SEARCH_DEBOUNCE_MS } = await import("./useSearchPalette");
const { useShellOverlays } = await import("@/composables/useShellOverlays");

const views: VueWrapper[] = [];

function mounted(): VueWrapper {
    const view = mount(TopbarSearch, { props: { shell }, attachTo: document.body });
    views.push(view);

    return view;
}

describe("the topbar search box", () => {
    beforeEach(() => {
        vi.useFakeTimers();
        asked.length = 0;
    });

    afterEach(() => {
        views.splice(0).forEach((view) => view.unmount());
        useShellOverlays().isSearchOpen.value = false;
        vi.useRealTimers();
    });

    it("takes the words typed into it and searches them, with no dialog of its own", async () => {
        const view = mounted();
        const box = view.get('input[aria-label="Search"]');

        expect(box.attributes("readonly")).toBeUndefined();

        await box.setValue("drivers");
        vi.advanceTimersByTime(SEARCH_DEBOUNCE_MS);

        expect(asked).toEqual([{ query: "drivers", within: null, limit: null, continuation: null }]);
        expect(box.attributes("aria-expanded")).toBe("true");
        expect(view.find('[role="dialog"]').exists()).toBe(false);
        expect(view.get('[role="region"]').isVisible()).toBe(true);
    });

    it("opens nothing on focus and shows its filter button only while it has focus", async () => {
        const view = mounted();
        const box = view.get('input[aria-label="Search"]');

        expect(view.find('[aria-label="Filter by type"]').exists()).toBe(false);

        await box.trigger("focusin");

        expect(box.attributes("aria-expanded")).toBe("false");
        expect(view.find('[aria-label="Filter by type"]').exists()).toBe(true);
    });

    it("closes its results when the words are cleared", async () => {
        const view = mounted();
        const box = view.get('input[aria-label="Search"]');
        await box.setValue("drivers");

        await box.setValue("");

        expect(box.attributes("aria-expanded")).toBe("false");
    });

    it("closes its results on Escape and keeps the words in the box", async () => {
        const view = mounted();
        const box = view.get('input[aria-label="Search"]');
        await box.setValue("drivers");

        await box.trigger("keydown", { key: "Escape" });

        expect(box.attributes("aria-expanded")).toBe("false");
        expect((box.element as HTMLInputElement).value).toBe("drivers");
    });
});
