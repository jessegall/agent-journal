// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { listPageLayout } from "./listPage.fixture";

const visits: string[] = [];
const visitOptions: { only?: string[] }[] = [];

vi.mock("@inertiajs/vue3", () => ({
    setLayoutProps: () => undefined,
    Link: { props: ["href", "only"], template: "<a :href='href' :data-only='(only ?? []).join()'><slot /></a>" },
    router: {
        get: (url: string, _data: unknown, options: { only?: string[] }) => {
            visits.push(url);
            visitOptions.push(options);
        },
        on: () => () => undefined,
    },
}));

const { default: ListPage } = await import("./ListPageLayout.vue");

const rows = [
    { key: "agent", label: "Agent", line: "Talks with you", href: "/profiles/agent", icon: "agents", mark: null, markLabel: null },
    { key: "subagent", label: "Subagent", line: "Reads only", href: "/profiles/subagent", icon: "agents", mark: "failed", markLabel: "Failed" },
] as const;

const notices = {
    empty: { icon: "agents", title: "No profiles", text: "Profiles show here." },
    start: { icon: "agents", title: "Profiles", text: "Choose one." },
} as const;

describe("ListPageLayout", () => {
    it("draws the layout a page object sends: rows with icon, mark and line, actions, views and filters", async () => {
        const props = listPageLayout({
            title: "Profiles",
            items: [...rows],
            selectedKey: "subagent",
            actions: {
                primary: {
                    label: "Add profile",
                    icon: null,
                    href: null,
                    dialog: "profile",
                    options: [{ label: "Write it yourself", icon: null, href: "/profiles/new", dialog: null, options: [], isDrafted: false, optionsLabel: null, only: [] }],
                    isDrafted: false,
                    optionsLabel: "More ways to add a profile",
                    only: [],
                },
                secondary: [],
                menu: [{ label: "Export", icon: null, href: "/profiles/export", dialog: null, options: [], isDrafted: false, optionsLabel: null, only: [] }],
                menuLabel: "More actions",
            },
            views: [{ label: "Profiles", href: "/profiles", isCurrent: true }],
            filters: [{ label: "Mine", href: "/profiles?filter=mine", isCurrent: false }],
            ...notices,
        });
        const view = mount(ListPage, { attachTo: document.body, props });

        const drawn = view.findAll("[data-list-page-row]");
        expect(drawn.map((row) => row.attributes("href"))).toEqual(["/profiles/agent", "/profiles/subagent"]);
        expect(drawn[0]?.text()).toContain("Talks with you");
        expect(drawn[1]?.get("[data-row-mark]").attributes("aria-label")).toBe("Failed");
        expect(view.find("[data-reader-start]").exists()).toBe(true);

        await view.get("[data-page-primary-options] button").trigger("click");
        // The layout holds no form named profile, so it hands the action to the page.
        expect(view.emitted<[{ dialog: string }]>("dialog")?.[0]?.[0].dialog).toBe("profile");
        expect(view.find("[data-page-menu]").exists()).toBe(true);
        expect(view.find("[data-page-primary-options]").exists()).toBe(true);
        expect(view.get("[data-page-views] [aria-current='page']").text()).toBe("Profiles");
        await view.get("[data-page-filters] button").trigger("click");
        expect(visits).toContain("/profiles?filter=mine");
        view.unmount();
    });

    it("draws only the centered empty state, with its one primary action, while the list holds nothing at all", () => {
        const option = { label: "Write it yourself", icon: null, href: "/profiles/new", dialog: null, options: [], isDrafted: false, optionsLabel: null, only: [] };
        const primary = { label: "Add profile", icon: null, href: "/profiles/new", dialog: null, options: [option], isDrafted: false, optionsLabel: "More ways", only: [] };
        const actions = { primary, secondary: [], menu: [], menuLabel: "More actions" };
        const filters = [{ label: "Mine", href: "/profiles?filter=mine", isCurrent: true }];
        const view = mount(ListPage, { props: listPageLayout({ ...notices, actions, filters, isBlank: true }) });

        expect(view.find("[data-list-page-blank] [data-list-page-empty]").exists()).toBe(true);
        expect(view.findAll("[data-page-primary]")).toHaveLength(1);
        expect(view.get("[data-page-primary]").classes()).toContain("bg-brand");
        expect(view.find("[data-page-primary-options]").exists()).toBe(false);
        expect(view.find("[data-page-filters]").exists()).toBe(false);
        expect(view.find("[data-reader-start]").exists()).toBe(false);
    });

    it("draws the reader beside an empty list once a reader is shown, such as a creation form opened from it", () => {
        const view = mount(ListPage, {
            props: { ...listPageLayout({ ...notices, isBlank: true }), isReaderShown: true },
            slots: { reader: "<div data-test-reader>Add an account</div>" },
        });

        expect(view.find("[data-list-page-blank]").exists()).toBe(false);
        expect(view.find("[data-test-reader]").exists()).toBe(true);
    });

    it("leads the empty state's call to action with a plus when the action brings no icon", () => {
        const primary = { label: "Add profile", icon: null, href: "/profiles/new", dialog: null, options: [], isDrafted: false, optionsLabel: null, only: [] };
        const actions = { primary, secondary: [], menu: [], menuLabel: "More actions" };
        const view = mount(ListPage, { props: listPageLayout({ ...notices, actions, isBlank: true }) });

        expect(view.get("[data-page-primary]").find("svg").exists()).toBe(true);
    });

    it("draws the empty state, and offers to clear a search that matches nothing", async () => {
        const empty = mount(ListPage, { props: listPageLayout({ ...notices }) });
        expect(empty.get("[data-list-page-empty]").text()).toContain("No profiles");

        const search = { label: "Search", words: "zebra", parameter: "q", clears: ["page"], noMatch: "Nothing matches", clearLabel: "Clear" };
        const searched = mount(ListPage, { props: listPageLayout({ search }) });
        expect(searched.get("[data-list-page-no-match]").text()).toContain("Nothing matches");
        await searched.get("[data-list-page-no-match] button").trigger("click");
        await flushPromises();
        expect(new URL(visits.at(-1) ?? "", "http://journal.local").searchParams.has("q")).toBe(false);
        expect(visitOptions.at(-1)?.only).toEqual(["results", "filters"]);
    });

    it("pages with links that request only the results", () => {
        const pager = { page: 1, lastPage: 3, first_page_url: null, prev_page_url: null, next_page_url: "/rows?page=2", last_page_url: "/rows?page=3" };
        const base = listPageLayout({ ...notices, items: [...rows] });
        const view = mount(ListPage, { props: { ...base, results: { ...base.results, pager } } });

        const next = view.get("[data-list-pager] a[href='/rows?page=2']");
        expect(next.attributes("data-only")).toBe("results");
    });

    it("reloads the results and the filters when a filter is chosen", async () => {
        const filters = [{ label: "Mine", href: "/profiles?filter=mine", isCurrent: false }];
        const view = mount(ListPage, { props: listPageLayout({ ...notices, items: [...rows], filters }) });

        await view.get("[data-page-filters] button").trigger("click");
        expect(visitOptions.at(-1)?.only).toEqual(["results", "filters"]);
    });
});
