// @vitest-environment happy-dom
import { expect, it } from "vitest";
import { nextTick, ref } from "vue";
import { readingChapter, readingContents, readingLink } from "@shared/testing/readingContents";
import type { ReadingContentsData } from "@/generated/types/core";
import { useShownContents } from "./useShownContents";

function contentsOf(...hrefs: string[]): ReadingContentsData {
    return readingContents(
        readingChapter(
            "Bookings",
            hrefs.map((href) => readingLink(href, href)),
        ),
    );
}

it("keeps the page that is read in the contents once it is deleted, until another one is read", async () => {
    const contents = ref<ReadingContentsData | null>(contentsOf("/books/1/pages/1", "/books/1/pages/2"));
    const path = ref("/books/1/pages/2");
    const shown = useShownContents(
        () => contents.value,
        () => path.value,
    );

    expect(shown.gonePath.value).toBeNull();

    contents.value = contentsOf("/books/1/pages/1");
    await nextTick();

    expect(shown.gonePath.value).toBe("/books/1/pages/2");
    expect(shown.shownContents.value?.chapters[0].pages).toHaveLength(2);

    path.value = "/books/1/pages/1";
    await nextTick();

    expect(shown.gonePath.value).toBeNull();
    expect(shown.shownContents.value?.chapters[0].pages).toHaveLength(1);
});

it("leaves out a page that was already gone when its link was opened", () => {
    const shown = useShownContents(
        () => contentsOf("/books/1/pages/1"),
        () => "/books/1/pages/2",
    );

    expect(shown.gonePath.value).toBeNull();
    expect(shown.shownContents.value?.chapters[0].pages).toHaveLength(1);
});
