// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h, nextTick, reactive } from "vue";
import type { SpotlightSearchData } from "@/generated/types/core";

type Visit = {
    data: Record<string, string | number>;
    only: string[];
    onSuccess: () => void;
    onFinish: () => void;
    onCancelToken: (token: { cancel: () => void }) => void;
};

const page = reactive<{ props: { spotlightSearch?: SpotlightSearchData } }>({ props: {} });
const visits: Visit[] = [];

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => page,
    router: { reload: (visit: Visit) => visits.push(visit) },
}));

const { SHOWN_STEP, periodName, useSpotlightSearch } = await import("./useSpotlightSearch");
const { SEARCH_DEBOUNCE_MS } = await import("./useSearchResults");

function mountSearch() {
    let search!: ReturnType<typeof useSpotlightSearch>;
    mount(
        defineComponent({
            setup() {
                search = useSpotlightSearch();

                return () => h("div");
            },
        }),
    );

    return search;
}

async function type(search: ReturnType<typeof useSpotlightSearch>, words: string): Promise<void> {
    search.words.value = words;
    await nextTick();
    vi.advanceTimersByTime(SEARCH_DEBOUNCE_MS);
}

function answer(visit: Visit, hasMore = false): void {
    const reply = { lines: [], found: [], count: 0, isCountCapped: false, hasMore, offers: [] };

    page.props = { spotlightSearch: reply };
    visit.onSuccess();
    visit.onFinish();
}

describe("the Spotlight's search", () => {
    beforeEach(() => {
        vi.useFakeTimers();
        vi.setSystemTime(new Date("2026-03-10T12:00:00"));
        visits.length = 0;
        page.props = {};
    });

    afterEach(() => vi.useRealTimers());

    it("sends the words alone while no filter is chosen", async () => {
        const search = mountSearch();

        await type(search, "socket");

        expect(visits).toHaveLength(1);
        expect(visits[0].only).toEqual(["spotlightSearch"]);
        expect(visits[0].data).toEqual({ search: "socket", shown: SHOWN_STEP });
    });

    it("sends each chosen filter at once, a period by the viewer's own days", async () => {
        const search = mountSearch();
        await type(search, "socket");

        search.filters.value = {
            chat: { value: "inbox:1", label: "Talk" },
            match: "any",
            writer: { value: "agent", name: "Any agent", mark: null },
            date: { type: "week" },
        };
        await nextTick();

        expect(visits.at(-1)?.data).toEqual({
            search: "socket",
            shown: SHOWN_STEP,
            in: "inbox:1",
            match: "any",
            from: "agent",
            after: new Date("2026-03-04T00:00:00").toISOString(),
        });
        expect(search.isNarrowed.value).toBe(true);
    });

    it("sends the whole days of a period of the viewer's own", async () => {
        const search = mountSearch();
        await type(search, "socket");

        search.filters.value = {
            ...search.filters.value,
            date: { type: "custom", start: "2026-03-01", end: "2026-03-02" },
        };
        await nextTick();

        expect(visits.at(-1)?.data.after).toBe(new Date("2026-03-01T00:00:00").toISOString());
        expect(visits.at(-1)?.data.before).toBe(new Date("2026-03-02T23:59:59.999").toISOString());
    });

    it("reads further down for more, keeping what shows meanwhile", async () => {
        const search = mountSearch();
        await type(search, "socket");
        answer(visits[0], true);

        search.readMore();

        expect(visits).toHaveLength(2);
        expect(visits[1].data.shown).toBe(2 * SHOWN_STEP);
        expect(search.search.value.hasMore).toBe(true);
    });

    it("forgets the words and the filters on reset", async () => {
        const search = mountSearch();
        await type(search, "socket");
        search.filters.value = { ...search.filters.value, match: "all" };

        search.reset();

        expect(search.words.value).toBe("");
        expect(search.isNarrowed.value).toBe(false);
    });

    it("names a period by its days", () => {
        expect(periodName({ type: "custom", start: "2026-11-01", end: "2026-11-30" })).toBe("1 – 30 Nov");
        expect(periodName({ type: "custom", start: "2025-11-14", end: "2026-01-03" })).toBe("14 Nov 2025 – 3 Jan 2026");
    });
});
