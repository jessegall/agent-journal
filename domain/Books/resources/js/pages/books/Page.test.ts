// @vitest-environment happy-dom
import { shallowMount } from "@vue/test-utils";
import { reactive } from "vue";
import { beforeEach, expect, it, vi } from "vitest";
import type { ReadingArticleData, ReaderAdditionData } from "@generated/types/core";
import type { BookPageDeletionData, BookPageStateData } from "@generated/types/books";

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: '<a :href="href"><slot /></a>' },
    useHttp: () => reactive({ post: () => Promise.resolve() }),
}));

vi.mock("@shared/shortcuts", () => ({ useShortcuts: () => undefined }));
vi.mock("../../composables/useRoomForChat", () => ({ useRoomForChat: () => undefined }));

const { default: Page } = await import("./Page.vue");
const { default: GonePage } = await import("../../components/page/GonePage.vue");
const { seenPage } = await import("../../seenPage");

const DELETION: BookPageDeletionData = {
    name: "Ada",
    time: "2026-12-25T10:00:00.000000Z",
    putBackHref: "/actions/PutBackBookPageCommand/p1",
    nearPages: [],
};

function pageProps(deletion: BookPageDeletionData | null) {
    const pageState = {
        status: "written",
        panel: null,
        news: null,
        deletion,
        href: "/books/b1/p1",
        bookHref: "/books/b1",
        readHref: "/books/b1/p1/read",
    } as unknown as BookPageStateData;

    return { article: {} as ReadingArticleData, recordComments: {} as ReaderAdditionData, pageState };
}

beforeEach(() => {
    seenPage.value = null;
});

it("keeps a page in sight that is deleted while somebody reads it", async () => {
    const page = shallowMount(Page, { props: pageProps(null) });

    await page.setProps(pageProps(DELETION));

    expect(page.findComponent(GonePage).exists()).toBe(false);
});

it("says a deleted page is gone when its reader left it and opens it again", () => {
    shallowMount(Page, { props: pageProps(null) }).unmount();

    const page = shallowMount(Page, { props: pageProps(DELETION) });

    expect(page.findComponent(GonePage).exists()).toBe(true);
});
