// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h, nextTick, reactive } from "vue";

type Visit = {
    data: { search: string };
    only: string[];
    onSuccess: () => void;
    onFinish: () => void;
    onCancelToken: (token: { cancel: () => void }) => void;
};

const page = reactive<{ props: { searchResults?: { key: string }[] } }>({ props: {} });
const visits: Visit[] = [];

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => page,
    router: { reload: (visit: Visit) => visits.push(visit) },
}));

const { MINIMUM_CHARACTERS, SEARCH_DEBOUNCE_MS, useSearchResults } = await import("./useSearchResults");

function mountSearch() {
    let search!: ReturnType<typeof useSearchResults>;
    mount(
        defineComponent({
            setup() {
                search = useSearchResults();

                return () => h("div");
            },
        }),
    );

    return search;
}

async function type(search: ReturnType<typeof useSearchResults>, words: string): Promise<void> {
    search.words.value = words;
    await nextTick();
}

describe("the search palette's reads", () => {
    beforeEach(() => {
        vi.useFakeTimers();
        visits.length = 0;
        page.props = {};
    });

    afterEach(() => vi.useRealTimers());

    it("reads only the searchResults prop with the words, after the debounce, and keeps the address", async () => {
        const search = mountSearch();

        await type(search, "so");
        expect(visits).toHaveLength(0);

        vi.advanceTimersByTime(SEARCH_DEBOUNCE_MS);

        expect(visits).toHaveLength(1);
        expect(visits[0]?.only).toEqual(["searchResults"]);
        expect(visits[0]?.data).toEqual({ search: "so" });
        expect(visits[0]).toMatchObject({ preserveUrl: true });
    });

    it("waits for the minimum number of characters and reads once for words typed in a burst", async () => {
        const search = mountSearch();

        await type(search, "s".repeat(MINIMUM_CHARACTERS - 1));
        vi.advanceTimersByTime(SEARCH_DEBOUNCE_MS);
        expect(visits).toHaveLength(0);
        expect(search.isTooShort.value).toBe(true);

        await type(search, "soc");
        await type(search, "sock");
        vi.advanceTimersByTime(SEARCH_DEBOUNCE_MS);

        expect(visits.map((visit) => visit.data.search)).toEqual(["sock"]);
    });

    it("lists the answer only for the words as they stand, and none after a reset", async () => {
        const search = mountSearch();
        await type(search, "sock");
        vi.advanceTimersByTime(SEARCH_DEBOUNCE_MS);
        page.props = { searchResults: [{ key: "note:1" }] };

        expect(search.results.value).toEqual([]);

        visits[0]?.onSuccess();
        visits[0]?.onFinish();
        expect(search.results.value).toEqual([{ key: "note:1" }]);
        expect(search.isLoading.value).toBe(false);

        await type(search, "socket");
        expect(search.results.value).toEqual([]);

        search.reset();
        expect(search.words.value).toBe("");
    });

    it("ignores the answer of a read a newer one replaced", async () => {
        const search = mountSearch();
        await type(search, "sock");
        vi.advanceTimersByTime(SEARCH_DEBOUNCE_MS);
        await type(search, "socket");
        vi.advanceTimersByTime(SEARCH_DEBOUNCE_MS);
        page.props = { searchResults: [{ key: "note:1" }] };

        visits[0]?.onSuccess();
        visits[0]?.onFinish();

        expect(search.results.value).toEqual([]);
        expect(search.isLoading.value).toBe(true);
    });

    it("cancels the read a newer search replaces and keeps the spinner through the debounce", async () => {
        const search = mountSearch();
        const cancel = vi.fn();
        await type(search, "sock");
        vi.advanceTimersByTime(SEARCH_DEBOUNCE_MS);
        visits[0]?.onCancelToken({ cancel });

        await type(search, "socket");

        expect(cancel).toHaveBeenCalledOnce();

        visits[0]?.onFinish();

        expect(search.isLoading.value).toBe(true);
    });

    it("keeps the answer of its own words when a late page prop of another search lands", async () => {
        const search = mountSearch();
        await type(search, "sock");
        vi.advanceTimersByTime(SEARCH_DEBOUNCE_MS);
        page.props = { searchResults: [{ key: "note:1" }] };
        visits[0]?.onSuccess();

        page.props = { searchResults: [{ key: "note:2" }] };

        expect(search.results.value).toEqual([{ key: "note:1" }]);
    });

    it("keeps the page errors of the palette reload", async () => {
        const search = mountSearch();
        await type(search, "sock");
        vi.advanceTimersByTime(SEARCH_DEBOUNCE_MS);

        expect(visits[0]).toMatchObject({ preserveErrors: true });
    });
});
