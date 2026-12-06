// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { ref } from "vue";
import type { PaletteHitData, PaletteSearchData, PaletteSourceData } from "@/generated/types/all";
import SearchPaletteResults from "./SearchPaletteResults.vue";
import type { useSearchPalette } from "./useSearchPalette";

const tasks: PaletteSourceData = { key: "tasks.task", label: "Tasks", display: "Tasks", icon: "todos" };
const docs: PaletteSourceData = { key: "documents.document", label: "Docs", display: "Docs", icon: "document" };

function hitIn(source: PaletteSourceData, title: string): PaletteHitData {
    return {
        sourceKey: source.key,
        sourceLabel: source.label,
        title,
        excerpt: "",
        score: 1,
        recordType: source.key,
        recordId: title,
        locationLabel: null,
        href: null,
    };
}

function searchOf(hits: PaletteHitData[], within: PaletteSourceData | null): ReturnType<typeof useSearchPalette> {
    const answer = { status: "complete", directOpen: null, hints: [], alternatives: [], narrowerScopes: [] } as unknown as PaletteSearchData;

    return {
        words: ref("search"),
        within: ref(within),
        sources: ref([tasks, docs]),
        hits: ref(hits),
        added: ref(0),
        answer: ref(answer),
        failed: ref(false),
        loading: ref(false),
        searchSoon: vi.fn(),
        continueSearch: vi.fn(),
        searchWithin: vi.fn(),
    } as unknown as ReturnType<typeof useSearchPalette>;
}

describe("the search results", () => {
    it("groups the hits by type in the order of the types, each row titled without a record number", () => {
        const search = searchOf([hitIn(docs, "Search design"), hitIn(tasks, "Search bar redesign")], null);
        const view = mount(SearchPaletteResults, { props: { search, unavailable: false } });

        const groups = view.findAll('[role="group"]');
        expect(groups.map((group) => group.attributes("aria-labelledby") && group.text())).toEqual([
            expect.stringContaining("Tasks"),
            expect.stringContaining("Docs"),
        ]);
        expect(view.text()).not.toMatch(/Task \d/);
    });

    it("shows a centred empty state that offers every type when a filtered search finds nothing", async () => {
        const search = searchOf([], tasks);
        const view = mount(SearchPaletteResults, { props: { search, unavailable: false } });

        expect(view.find("[data-no-matches]").text()).toContain("No tasks match");
        await view.get("[data-no-matches] button").trigger("click");
        expect(view.emitted("searchAll")).toHaveLength(1);
    });
});
