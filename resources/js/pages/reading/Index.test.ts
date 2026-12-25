// @vitest-environment happy-dom
import { flushPromises, mount, type VueWrapper } from "@vue/test-utils";
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import type { ReadingChapterData, ReadingLinkData, ReadingPageLayout } from "@/generated/types/core";
import { keepPageBefore } from "@shared/pageBefore";
import { reloads, resetInertiaPage, testPage, visits } from "@shared/testing/inertiaPage";

vi.mock("@inertiajs/vue3", async () => (await import("@shared/testing/inertiaPage")).standInInertia());

const { default: Index } = await import("./Index.vue");

let view: VueWrapper;

function link(label: string, href: string): ReadingLinkData {
    return { label, href, icon: null, note: null, mark: null };
}

function chapter(label: string, pages: ReadingLinkData[]): ReadingChapterData {
    return { label, pages, href: null, count: pages.length, isOpen: false, mark: null };
}

const BOOK: ReadingPageLayout = {
    title: "When a slot is free",
    isFullScreen: true,
    name: "Workshop planner",
    back: null,
    contents: {
        chapters: [
            chapter("The shop", [link("Opening hours", "/book/1")]),
            chapter("A booking", [link("From call to pick-up", "/book/2"), link("When a slot is free", "/book/3")]),
        ],
        sections: [],
        overview: null,
        chaptersLabel: null,
        hasNames: false,
    },
    searchLabel: "Search this book",
    article: {
        title: "When a slot is free",
        chapter: "A booking",
        summary: "The planner says <em>at once</em> whether it fits.",
        blocks: [{ html: "<p>420 minutes a day.</p>", note: null, fold: null, codes: [] }],
        outline: [
            { level: 2, text: "Minutes on a day", anchor: "heading-minutes" },
            { level: 2, text: "Parts first", anchor: "heading-parts" },
        ],
        related: [],
        previous: link("From call to pick-up", "/book/2"),
        next: null,
    },
    mainComponent: null,
    bar: null,
    contentsEditor: null,
    breadcrumbs: [],
    hasTopBar: false,
};

function open(changes: Partial<ReadingPageLayout> = {}): void {
    view = mount(Index, { props: { ...BOOK, ...changes }, attachTo: document.body });
}

function press(key: string, options: KeyboardEventInit = {}): void {
    window.dispatchEvent(new KeyboardEvent("keydown", { key, bubbles: true, cancelable: true, ...options }));
}

beforeEach(() => {
    resetInertiaPage();
    testPage.url = "/book/3";
    testPage.props = { ...testPage.props, installation: { name: "Journal" } };
    window.sessionStorage.clear();
    window.localStorage.clear();
});

afterEach(() => view.unmount());

it("draws the page with its contents, the open chapter unfolded and the open page marked", () => {
    open();

    expect(view.get("h1").text()).toBe("When a slot is free");
    expect(view.get("[data-contents-sidebar] [aria-current=page]").text()).toBe("When a slot is free");
    expect(view.findAll("[data-contents-chapter] [aria-expanded=true]").map((chapter) => chapter.text())).toEqual([
        "A booking",
    ]);
    expect(view.findAll("[data-page-outline] a").map((heading) => heading.text())).toEqual([
        "Minutes on a day",
        "Parts first",
    ]);
});

it("keeps the page that is read in the contents, struck through, when somebody deletes it meanwhile", async () => {
    open();

    const chapters = BOOK.contents?.chapters ?? [];
    const [shop, booking] = chapters;

    await view.setProps({
        contents: { ...BOOK.contents!, chapters: [shop, { ...booking, pages: booking.pages.slice(0, 1) }] },
    });

    const gone = view.get("[data-contents-sidebar] [aria-current=page]");

    expect(gone.text()).toBe("When a slot is free");
    expect(gone.find(".line-through").exists()).toBe(true);
});

it("folds and unfolds a chapter", async () => {
    open();

    const shop = view.findAll("[data-contents-chapter] [aria-expanded]")[0];

    await shop.trigger("click");
    expect(shop.attributes("aria-expanded")).toBe("true");
    await shop.trigger("click");
    expect(shop.attributes("aria-expanded")).toBe("false");
});

it("goes to the page before with the left arrow, and nowhere where there is no page after", () => {
    open();
    press("ArrowRight");
    press("ArrowLeft");

    expect(visits.map(({ href }) => href)).toEqual(["/book/2"]);
});

it("leaves the arrows to a field that is typed in", () => {
    open();
    view.get("input").element.dispatchEvent(new KeyboardEvent("keydown", { key: "ArrowLeft", bubbles: true }));

    expect(visits).toEqual([]);
});

it("leads back to the page the reader came from, by name and with Escape", () => {
    keepPageBefore({ label: "Automations", href: "/automations" });
    open();

    expect(view.get("[data-contents-sidebar] [data-reading-back]").text()).toContain("Automations");
    press("Escape");

    expect(visits.map(({ href }) => href)).toEqual(["/automations"]);
});

it("leaves Escape to an open menu, and not to one that was closed", () => {
    keepPageBefore({ label: "Automations", href: "/automations" });
    open();

    const menu = document.createElement("div");

    menu.setAttribute("role", "menu");
    document.body.append(menu);
    press("Escape");
    expect(visits).toEqual([]);

    menu.style.display = "none";
    press("Escape");
    expect(visits.map(({ href }) => href)).toEqual(["/automations"]);

    menu.remove();
});

it("leads back to where the page says when it says so", () => {
    keepPageBefore({ label: "Automations", href: "/automations" });
    open({ back: link("Books", "/books") });

    expect(view.get("[data-reading-back]").attributes("href")).toBe("/books");
});

it("shows what a search found in place of the page, and Escape clears it first", async () => {
    vi.useFakeTimers();
    open();
    await view.get("input").setValue("part");
    vi.runAllTimers();
    vi.useRealTimers();

    expect(reloads[0]).toMatchObject({ only: ["hitGroups"], data: { words: "part" } });

    await view.setProps({
        hitGroups: [
            {
                label: "",
                hits: [
                    {
                        title: "Parts first",
                        href: "/book/3#parts",
                        excerpt: "A part apart",
                        place: null,
                        isName: false,
                    },
                ],
            },
        ],
    });

    expect(view.find("h1").exists()).toBe(false);
    expect(view.findAll("[data-search-hit] [data-highlight]").map((mark) => mark.text())).toEqual(["Part", "part"]);

    press("Escape");
    await flushPromises();

    expect(view.find("h1").exists()).toBe(true);
    expect(visits).toEqual([]);
});

it("says that nothing was found, with the words", async () => {
    open({ hitGroups: [{ label: "", hits: [] }] });
    await view.get("input").setValue("invoice");

    expect(view.get("[data-reading-state]").text()).toContain("“invoice”");
});

it("draws a page that stands alone without contents, search or steps", () => {
    open({ contents: null, searchLabel: null, article: { ...BOOK.article!, previous: null } });

    expect(view.find("[data-contents-sidebar]").exists()).toBe(false);
    expect(view.find("input").exists()).toBe(false);
    expect(view.find("[data-reading-footer]").exists()).toBe(false);
    expect(view.find("[data-reading-back]").exists()).toBe(true);
});

it("opens a link in the text in place, so the contents stay as they are", () => {
    open({
        article: {
            ...BOOK.article!,
            blocks: [{ html: `<p><a href="/book/2">Before</a></p>`, note: null, fold: null, codes: [] }],
        },
    });
    view.get("[data-reader-scroll] p a").element.dispatchEvent(
        new MouseEvent("click", { bubbles: true, cancelable: true }),
    );

    expect(visits).toHaveLength(1);
    expect(String(visits[0].href)).toMatch(/\/book\/2$/);
    expect(visits[0].options).toEqual({ preserveState: true });
});
