// @vitest-environment happy-dom
import { mount, type VueWrapper } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import { h } from "vue";
import type { ListPageItemData, ListResultsData, ListSectionData } from "@/generated/types/core";
import { listPageLayout } from "@shared/testing/listPage";

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    usePage: () => ({ props: { shell } }),
}));

vi.mock("@shared/reducedMotion", () => ({ prefersReducedMotion: () => true }));

const { default: ListPageItems } = await import("./ListPageItems.vue");

const ROW_HEIGHT = 50;

function row(key: string, section: string | null): ListPageItemData {
    return {
        key,
        label: key,
        line: null,
        href: `/rows/${key}`,
        icon: "document",
        iconStatus: null,
        iconStatusLabel: null,
        isUnread: false,
        lineType: null,
        section,
        contextMenu: null,
        actions: [],
    };
}

function section(key: string, total: number, isRest: boolean): ListSectionData {
    return { key, label: key, total, isRest };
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

    return mount(Scroller, { attachTo: document.body, props: { results: shown } });
}

function linesOf(view: VueWrapper): string[] {
    return view.findAll("li").map((line) => line.text());
}

describe("ListPageItems", () => {
    afterEach(() => {
        vi.restoreAllMocks();
        document.body.innerHTML = "";
    });

    it("draws no heading on a page that names no sections", () => {
        const { results } = listPageLayout({ items: [row("first", null), row("second", null)] });

        expect(linesOf(drawn(results))).toEqual(["first", "second"]);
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
});
