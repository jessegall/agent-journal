// @vitest-environment happy-dom
import { mount, type VueWrapper } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import { h } from "vue";
import { menuHosted } from "@shared/testing/pageActionHost";
import type { ListGroupData, ListPageItemData, ListResultsData, ListSectionData } from "@/generated/types/core";
import { listPageLayout } from "@shared/testing/listPage";

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    http: { onRequest: () => () => undefined },
    router: { reload: vi.fn() },
    usePage: () => ({ props: { shell } }),
}));

vi.mock("@shared/reducedMotion", () => ({ prefersReducedMotion: () => true }));

const { router } = await import("@inertiajs/vue3");
const { default: ListPageItems } = await import("./ListPageItems.vue");

const ROW_HEIGHT = 50;

function row(key: string, section: string | null): ListPageItemData {
    return {
        image: null,
        key,
        label: key,
        line: null,
        href: `/rows/${key}`,
        icon: "document",
        iconStatus: null,
        iconStatusLabel: null,
        driverMark: null,
        detail: null,
        tag: null,
        isUnread: false,
        lineType: null,
        section,
        ownerGroup: null,
        sharedWith: null,
        contextMenu: null,
        actions: [],
    };
}

function section(key: string, total: number, isRest: boolean): ListSectionData {
    return { key, label: key, total, isRest, isFolding: false, isFolded: false, hiddenGroupCount: 0 };
}

/** A chat with records in the list, as the server gives it. */
function group(key: string, total: number, given: Partial<ListGroupData> = {}): ListGroupData {
    return {
        key,
        section: null,
        label: `Chat ${key}`,
        detail: "Wren",
        icon: "speech",
        mark: null,
        total,
        hiddenCount: 0,
        isFolded: false,
        isGone: false,
        hasHead: true,
        menu: { key: "list-group", subject: key, groups: [], forms: [] },
        handOver: null,
        ...given,
    };
}

/** The results of a list whose rows stand under chats, each row named after its chat and its place in it. */
function groupedResults(groups: ListGroupData[], sections: ListSectionData[] = []): ListResultsData {
    const items = groups.flatMap(({ key, section, total, hiddenCount }) =>
        Array.from({ length: total - hiddenCount }, (_, index) => ({
            ...row(`${key}-${index + 1}`, section),
            ownerGroup: key,
        })),
    );

    return listPageLayout({ items, sections, groups }).results;
}

/** The results of a list whose sections fold, with the done rows folded from the start. */
function foldingResults(open: string[], done: string[]): ListResultsData {
    const items = [...open.map((key) => row(key, "open")), ...done.map((key) => row(key, "done"))];

    const sections = [
        { ...section("open", open.length, false), isFolding: true },
        { ...section("done", done.length, false), isFolding: true, isFolded: true },
    ].filter(({ total }) => total > 0);

    return listPageLayout({ items, sections }).results;
}

/** The results of a list with starred rows above the others. */
function results(starred: string[], others: string[]): ListResultsData {
    const items = [...starred.map((key) => row(key, "starred")), ...others.map((key) => row(key, "others"))];

    const sections = [section("starred", starred.length, false), section("others", others.length, true)].filter(
        ({ total }) => total > 0,
    );

    return listPageLayout({ items, sections }).results;
}

/** The list in a part of the page that scrolls, as its layout draws it. */
function drawn(shown: ListResultsData): VueWrapper {
    const { frame } = listPageLayout();

    const Scroller = {
        props: ["results"],
        render(this: { results: ListResultsData }) {
            return h("div", { "scroll-region": "" }, [
                h(ListPageItems, { frame, results: this.results, selectedKey: null, listHref: "/rows" }),
            ]);
        },
    };

    return mount(menuHosted(Scroller), { attachTo: document.body, props: { results: shown } });
}

function linesOf(view: VueWrapper): string[] {
    return view.findAll("li").map((line) => line.text());
}

describe("ListPageItems", () => {
    beforeEach(() => vi.stubGlobal("matchMedia", () => ({ matches: true })));

    afterEach(() => {
        vi.restoreAllMocks();
        vi.mocked(router.reload).mockClear();
        document.body.innerHTML = "";
        localStorage.clear();
    });

    it("draws no heading on a page that names no sections", () => {
        const { results } = listPageLayout({ items: [row("first", null), row("second", null)] });

        expect(linesOf(drawn(results))).toEqual(["first", "second"]);
    });

    it("draws the image of a row in the place of its icon", () => {
        const items = [{ ...row("first", null), image: "/integrations/icons/1" }, row("second", null)];
        const images = drawn(listPageLayout({ items }).results).findAll("[data-site-icon] img");

        expect(images.map((image) => image.attributes("src"))).toEqual(["/integrations/icons/1"]);
    });

    it("draws the head of each chat with its agent and count above its rows, and folds it", async () => {
        const view = drawn(groupedResults([group("a", 1), group("b", 1, { isFolded: true })]));

        expect(linesOf(view)).toEqual(["Chat aWren1", "a-1", "Chat bWren1"]);

        await view.get("[data-owner-group='a'] [data-group-fold]").trigger("click");

        expect(linesOf(view)).toEqual(["Chat aWren1", "Chat bWren1"]);
    });

    it("ends a list without sections in a line that asks for its other chats", async () => {
        const results = { ...groupedResults([group("a", 1)]), hiddenGroupCount: 12 };
        const view = drawn(results);

        expect(linesOf(view)).toEqual(["Chat aWren1", "a-1", "12 more chats"]);

        await view.findAll("button").at(-1)?.trigger("click");

        expect(vi.mocked(router.reload)).toHaveBeenCalledOnce();
    });

    it("ends a chat that does not show all of its rows in a line that says how many are left", () => {
        const view = drawn(groupedResults([group("a", 3, { hiddenCount: 2 })]));

        expect(linesOf(view)).toEqual(["Chat aWren3", "a-1", "2 more"]);
    });

    it("asks for the rows of a folded chat once it opens", async () => {
        const groups = [group("1", 1), group("2", 7, { hiddenCount: 7, isFolded: true })];
        const view = drawn(groupedResults(groups));

        expect(vi.mocked(router.reload)).not.toHaveBeenCalled();

        await view.findAll("[role=heading]")[1]?.get("button").trigger("click");

        expect(vi.mocked(router.reload)).toHaveBeenCalledOnce();
    });

    it("draws the rows of the chosen chat right under the section, and what is shared with it under a head", () => {
        const inOpen = { section: "open" };
        const groups = [
            group("a", 1, { ...inOpen, hasHead: false }),
            group("b", 1, { ...inOpen, label: "Shared with Wren", detail: null }),
        ];

        const view = drawn(groupedResults(groups, [{ ...section("open", 2, false), isFolding: true }]));

        expect(linesOf(view)).toEqual(["open2", "a-1", "Shared with Wren1", "b-1"]);
    });

    it("draws the heading of each section with its full count above its items", () => {
        const view = drawn(results(["first"], ["second", "third"]));

        expect(linesOf(view)).toEqual(["starred1", "first", "others2", "second", "third"]);
        expect(view.findAll("[role='heading']").map((heading) => heading.text())).toEqual(["starred", "others"]);
    });

    it("leaves the heading of the rest out while it stands alone, and keeps that of any other section", () => {
        expect(linesOf(drawn(results([], ["first"])))).toEqual(["first"]);
        expect(linesOf(drawn(results(["first"], [])))).toEqual(["starred1", "first"]);
    });

    it("leaves the heading of the rest out while it stands above the others", () => {
        const restFirst = {
            ...results(["last"], ["first"]),
            sections: [section("others", 1, true), section("starred", 1, false)],
        };

        expect(linesOf(drawn(restFirst))).toEqual(["first", "starred1", "last"]);
    });

    it("goes on in the section where the page before it stopped", () => {
        const secondPage = {
            ...results([], ["fifty-first"]),
            sections: [section("starred", 14, false), section("others", 37, true)],
        };

        expect(linesOf(drawn(secondPage))).toEqual(["others37", "fifty-first"]);
    });

    it("takes the focus along with an item that changes section", async () => {
        const view = drawn(results(["first"], ["second", "third"]));
        const third = view.get<HTMLElement>("[data-list-page-row='third']").element;

        third.focus();
        await view.setProps({ results: results(["first", "third"], ["second"]) });

        expect(linesOf(view)).toEqual(["starred2", "first", "third", "others1", "second"]);
        expect(document.activeElement).toBe(third);
    });

    it("stays where it is read when an item leaves for a section above", async () => {
        const view = drawn(results(["first"], ["second", "third", "fourth", "fifth"]));
        const scroller = view.element as HTMLElement;

        vi.spyOn(HTMLElement.prototype, "getBoundingClientRect").mockImplementation(function (this: HTMLElement) {
            const place = [...(this.parentElement?.children ?? [])].indexOf(this);
            const top = this === scroller ? 0 : place * ROW_HEIGHT - scroller.scrollTop;

            return new DOMRect(0, top, 0, ROW_HEIGHT);
        });

        scroller.scrollTop = 4 * ROW_HEIGHT;
        await view.setProps({ results: results(["first", "fifth"], ["second", "third", "fourth"]) });

        expect(scroller.scrollTop).toBe(5 * ROW_HEIGHT);
    });

    it("shows a section that starts folded by its heading and full count alone", () => {
        const view = drawn(foldingResults(["first"], ["second", "third"]));

        expect(linesOf(view)).toEqual(["open1", "first", "done2"]);
        expect(view.findAll("[role='heading']")).toHaveLength(2);
    });

    it("remembers which section a user folded or opened", async () => {
        const [open, done] = drawn(foldingResults(["first"], ["second"])).findAll("[data-list-group]");

        await open.trigger("click");
        await done.trigger("click");

        const again = drawn(foldingResults(["first"], ["second"]));

        await again.vm.$nextTick();

        expect(linesOf(again)).toEqual(["open1", "done1", "second"]);
    });

    it("keeps a section that stands alone open, with nothing to fold it", () => {
        const view = drawn(foldingResults([], ["first"]));

        expect(linesOf(view)).toEqual(["done1", "first"]);
        expect(view.find("button[data-list-group]").exists()).toBe(false);
    });

    it("says on a folded section how many of all its items wait for somebody", async () => {
        const shown = foldingResults(["first"], ["second"]);
        const items = shown.items.map((item) =>
            item.key === "first" ? { ...item, iconStatus: "waiting" as const } : item,
        );
        const sections = shown.sections.map((found) => (found.key === "open" ? { ...found, total: 60 } : found));
        const view = drawn({ ...shown, items, sections });

        expect(view.find("[data-list-group-waiting]").exists()).toBe(false);

        await view.get("[data-list-group]").trigger("click");

        const counts = view.findAll("[data-list-group-waiting]");

        expect(counts).toHaveLength(1);
        expect(counts[0].text()).toMatch(/^!\s*60$/);
    });
});
