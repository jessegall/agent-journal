// @vitest-environment happy-dom
import { expect, it } from "vitest";
import { nextTick, ref } from "vue";
import type { ReadingContentsData } from "@/generated/types/core";
import { useGonePage } from "./useGonePage";

function contentsOf(...hrefs: string[]): ReadingContentsData {
    return {
        chapters: hrefs.map((href) => ({ label: href, pages: [], href, isOpen: false })),
        sections: [],
        overview: null,
        hasNames: false,
    };
}

it("keeps the page that is read in the contents once it is deleted, until another one is read", async () => {
    const contents = ref<ReadingContentsData | null>(contentsOf("/books/1/pages/1", "/books/1/pages/2"));
    const path = ref("/books/1/pages/2");
    const shown = useGonePage(
        () => contents.value,
        () => path.value,
    );

    expect(shown.gonePath.value).toBeNull();

    contents.value = contentsOf("/books/1/pages/1");
    await nextTick();

    expect(shown.gonePath.value).toBe("/books/1/pages/2");
    expect(shown.shownContents.value?.chapters).toHaveLength(2);

    path.value = "/books/1/pages/1";
    await nextTick();

    expect(shown.gonePath.value).toBeNull();
    expect(shown.shownContents.value?.chapters).toHaveLength(1);
});

it("leaves out a page that was already gone when its link was opened", () => {
    const shown = useGonePage(
        () => contentsOf("/books/1/pages/1"),
        () => "/books/1/pages/2",
    );

    expect(shown.gonePath.value).toBeNull();
    expect(shown.shownContents.value?.chapters).toHaveLength(1);
});
