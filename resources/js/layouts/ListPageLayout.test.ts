// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { hosted } from "@shared/testing/pageActionHost";
import type { CreationFormData, ListLandingData, ListPageItemData } from "@/generated/types/core";
import { listPageLayout } from "./listPage.fixture";

const visits: string[] = [];
const visitOptions: { only?: string[] }[] = [];

vi.mock("@inertiajs/vue3", () => ({
    useForm: (data: Record<string, string>) => ({ ...data, errors: {}, processing: false, post: () => undefined }),
    setLayoutProps: () => undefined,
    useProp: () => ({ value: { value: null } }),
    usePage: () => ({ props: {} }),
    Link: { props: ["href", "only"], template: "<a :href='href' :data-only='(only ?? []).join()'><slot /></a>" },
    router: {
        get: (url: string, _data: unknown, options: { only?: string[] }) => {
            visits.push(url);
            visitOptions.push(options);
        },
        visit: (url: string) => visits.push(url),
        on: () => () => undefined,
    },
}));

const { default: ListPage } = await import("./ListPageLayout.vue");

const rows: ListPageItemData[] = [
    {
        key: "agent",
        label: "Agent",
        line: "Talks with you",
        href: "/agents/first",
        icon: "agents",
        mark: null,
        markLabel: null,
        contextMenu: null,
        actions: [],
    },
    {
        key: "subagent",
        label: "Subagent",
        line: "Reads only",
        href: "/agents/second",
        icon: "agents",
        mark: "failed",
        markLabel: "Failed",
        contextMenu: null,
        actions: [],
    },
];

const notices = {
    empty: { icon: "agents", title: "No agents", text: "Agents show here." },
} as const;

const landing: ListLandingData = {
    title: "Agents",
    ways: [],
    sections: [{ title: "Working now", lines: [{ text: "Ada" }], count: 1 }],
};

describe("ListPageLayout", () => {
    it("draws the heading of a section once, above the first row that names it", () => {
        const [first, second] = rows;
        const items = [
            { ...first!, section: "Enabled" },
            { ...second!, section: "Enabled" },
            { ...first!, key: "third", section: "Disabled" },
        ];
        const props = listPageLayout({ title: "Agents", items, ...notices });
        const view = mount(hosted(ListPage), { props });

        const headings = view.findAll("[data-list-section]").map((heading) => heading.text());

        expect(headings).toEqual(["Enabled", "Disabled"]);
    });

    it("draws the layout a page object sends: rows with icon, mark and line, actions, views and filters", async () => {
        const props = listPageLayout({
            title: "Agents",
            items: [...rows],
            selectedKey: "subagent",
            actions: {
                primary: {
                    label: "Add agent",
                    icon: null,
                    href: null,
                    dialog: "agent",
                    options: [
                        {
                            label: "Write it yourself",
                            icon: null,
                            href: "/agents/new",
                            dialog: null,
                            options: [],
                            isDrafted: false,
                            optionsLabel: null,
                            only: [],
                            method: "get" as const,
                            confirm: null,
                            isDownload: false,
                            isDangerous: false,
                            disabledReason: null,
                            key: null,
                        },
                    ],
                    isDrafted: false,
                    optionsLabel: "More ways to add an agent",
                    only: [],
                    method: "get" as const,
                    confirm: null,
                    isDownload: false,
                    isDangerous: false,
                    disabledReason: null,
                    key: null,
                },
                secondary: [],
                menu: {
                    label: "More actions",
                    actions: [
                        {
                            label: "Export",
                            icon: null,
                            href: "/agents/export",
                            dialog: null,
                            options: [],
                            isDrafted: false,
                            optionsLabel: null,
                            only: [],
                            method: "get" as const,
                            confirm: null,
                            isDownload: false,
                            isDangerous: false,
                            disabledReason: null,
                            key: null,
                        },
                    ],
                },
            },
            views: [{ label: "Agents", href: "/agents", isCurrent: true }],
            filters: [{ label: "Mine", href: "/agents?filter=mine", isCurrent: false }],
            dialogs: [
                { name: "agent", component: { owner: null, path: "components/feedback/EmptyState" }, values: {} },
            ],
            ...notices,
            landing,
        });
        const view = mount(hosted(ListPage), {
            attachTo: document.body,
            props: { ...props, pageProps: { title: "A new agent" } },
        });

        const drawn = view.findAll("[data-list-page-row]");
        expect(drawn.map((row) => row.attributes("href"))).toEqual(["/agents/first", "/rows"]);
        expect(drawn[0]?.text()).toContain("Talks with you");
        expect(drawn[1]?.get("[data-row-mark]").attributes("aria-label")).toBe("Failed");
        expect(view.get("[data-list-landing]").text()).toContain("Working now");

        await view.get("[data-page-primary-options] button").trigger("click");
        // The frame holds no form named agent, but declares a dialog of that name.
        await vi.dynamicImportSettled();
        await flushPromises();
        expect(view.text()).toContain("A new agent");
        expect(view.find("[data-page-menu]").exists()).toBe(true);
        expect(view.find("[data-page-primary-options]").exists()).toBe(true);
        expect(view.get("[data-page-views] [aria-current='page']").text()).toBe("Agents");
        await view.get("[data-page-filters] button").trigger("click");
        expect(visits).toContain("/agents?filter=mine");
        view.unmount();
    });

    it("opens with the dialog the page names, and goes back to the list when it closes", async () => {
        const props = listPageLayout({
            items: [...rows],
            listHref: "/projects",
            dialogs: [
                {
                    name: "projects.add.step",
                    component: { owner: null, path: "components/feedback/EmptyState" },
                    values: {},
                },
            ],
        });
        const view = mount(hosted(ListPage), {
            attachTo: document.body,
            props: { ...props, openedDialog: "projects.add.step", pageProps: { title: "Choose a folder" } },
        });

        await vi.dynamicImportSettled();
        await flushPromises();

        expect(view.text()).toContain("Choose a folder");

        view.findComponent({ name: "EmptyState" }).vm.$emit("close");
        await flushPromises();

        expect(visits).toContain("/projects");
        view.unmount();
    });

    it("draws only the empty state with the page's action, in the middle, while the list holds nothing at all", () => {
        const option = {
            label: "Write it yourself",
            icon: null,
            href: "/agents/new",
            dialog: null,
            options: [],
            isDrafted: false,
            optionsLabel: null,
            only: [],
            method: "get" as const,
            confirm: null,
            isDownload: false,
            isDangerous: false,
            disabledReason: null,
            key: null,
        };
        const primary = {
            label: "Add agent",
            icon: null,
            href: "/agents/new",
            dialog: null,
            options: [option],
            isDrafted: false,
            optionsLabel: "More ways",
            only: [],
            method: "get" as const,
            confirm: null,
            isDownload: false,
            isDangerous: false,
            disabledReason: null,
            key: null,
        };
        const actions = { primary, secondary: [] };
        const filters = [{ label: "Mine", href: "/agents?filter=mine", isCurrent: true }];
        const view = mount(hosted(ListPage), {
            props: listPageLayout({ ...notices, actions, filters, isBlank: true }),
        });

        expect(view.find("[data-list-page-blank] [data-list-page-items]").exists()).toBe(false);
        expect(view.get("[data-list-page-empty] [data-page-primary]").classes()).toContain("bg-brand");
        expect(view.find("[data-list-page-empty] [data-page-primary-options]").exists()).toBe(false);
        expect(view.find("[data-page-filters]").exists()).toBe(false);
        expect(view.find("[data-list-landing]").exists()).toBe(false);
    });

    it("shows no start panel and no header beside a list that has no records at all", () => {
        const search = {
            label: "Search agents",
            words: "",
            noMatch: "No agents match",
            clearLabel: "Clear search",
            parameter: "search",
            href: "/agents",
        };
        const view = mount(hosted(ListPage), {
            props: listPageLayout({ ...notices, isBlank: true, landing, search }),
        });

        expect(view.find("[data-list-landing]").exists()).toBe(false);
        expect(view.find("h1").exists()).toBe(false);
        expect(view.get("[data-list-page-empty-place]").classes()).toContain("items-center");
        expect(view.get("[data-list-page-empty]").text()).toContain("No agents");
        expect(view.find("input[type=search]").exists()).toBe(false);
    });

    it("shows the page's note also when there is nothing to list", () => {
        const note = "Cleaning up: Atlas.";
        const view = mount(hosted(ListPage), {
            props: listPageLayout({ ...notices, note, isBlank: true }),
        });

        expect(view.get("[data-list-page-empty] [data-list-page-note]").text()).toBe(note);
    });

    it("draws the named component beside an empty list, with the page's own props", async () => {
        const slotComponent = { owner: null, path: "components/list/ListLanding" };
        const pageProps = { landing: { ...landing, title: "Review" } };
        const view = mount(hosted(ListPage), {
            props: { ...listPageLayout({ ...notices, isBlank: true, slotComponent }), pageProps },
        });
        await vi.dynamicImportSettled();
        await flushPromises();

        expect(view.get("[data-list-landing]").text()).toContain("Review");
        expect(view.find("[data-list-page-empty]").exists()).toBe(true);
    });

    it("gives a record that needs the width the whole page, with the list hidden", async () => {
        const slotComponent = { owner: null, path: "components/reader/RecordReader" };
        const layout = listPageLayout({
            ...notices,
            title: "Agents",
            items: [...rows],
            slotComponent,
            isListHidden: true,
        });
        const reader = {
            title: "First agent",
            facts: [],
            fields: [],
            sections: [],
            settings: [],
            factSections: [],
            notices: [],
            textBlocks: [],
            contextMenu: null,
            menu: null,
        };
        const view = mount(hosted(ListPage), { props: { ...layout, pageProps: { reader } } });
        await vi.dynamicImportSettled();
        await flushPromises();

        expect(view.find("[data-list-page-items]").exists()).toBe(false);
        expect(view.get("[data-reader]").text()).toContain("First agent");
        expect(view.get("[data-reader-back]").attributes("href")).toBe("/rows");
    });

    it("leads the empty state's call to action with a plus when the action brings no icon", () => {
        const primary = {
            label: "Add agent",
            icon: null,
            href: "/agents/new",
            dialog: null,
            options: [],
            isDrafted: false,
            optionsLabel: null,
            only: [],
            method: "get" as const,
            confirm: null,
            isDownload: false,
            isDangerous: false,
            disabledReason: null,
            key: null,
        };
        const actions = { primary, secondary: [] };
        const view = mount(hosted(ListPage), { props: listPageLayout({ ...notices, actions, isBlank: true }) });

        expect(view.get("[data-list-page-empty] [data-page-primary]").find("svg").exists()).toBe(true);
    });

    it("draws the empty state when it lists nothing", () => {
        const empty = mount(hosted(ListPage), { props: listPageLayout({ ...notices }) });

        expect(empty.get("[data-list-page-empty]").text()).toContain("No agents");
    });

    it("pages with links that request only the results", () => {
        const pager = {
            page: 1,
            lastPage: 3,
            first_page_url: null,
            prev_page_url: null,
            next_page_url: "/rows?page=2",
            last_page_url: "/rows?page=3",
        };
        const base = listPageLayout({ ...notices, items: [...rows] });
        const view = mount(hosted(ListPage), { props: { ...base, results: { ...base.results, pager } } });

        const next = view.get("[data-list-pager] a[href='/rows?page=2']");
        expect(next.attributes("data-only")).toBe("results");
    });

    it("reloads the results and the filters when a filter is chosen", async () => {
        const filters = [{ label: "Mine", href: "/agents?filter=mine", isCurrent: false }];
        const view = mount(hosted(ListPage), { props: listPageLayout({ ...notices, items: [...rows], filters }) });

        await view.get("[data-page-filters] button").trigger("click");
        expect(visitOptions.at(-1)?.only).toEqual(["results", "filters"]);
    });

    it("opens the creation form an action names, and closes it on cancel", async () => {
        const action = {
            label: "New note",
            icon: null,
            href: null,
            dialog: "notes.create",
            options: [],
            isDrafted: false,
            optionsLabel: null,
            only: [],
            method: "get" as const,
            confirm: null,
            isDownload: false,
            isDangerous: false,
            disabledReason: null,
            key: null,
        };
        const form: CreationFormData = {
            dialog: "notes.create",
            title: "New note",
            fields: [
                {
                    name: "title",
                    label: "Title",
                    type: "text",
                    placeholder: "What needs doing",
                    value: "",
                    options: [],
                    chosen: [],
                    hint: "",
                    columns: [],
                    entries: [],
                    addLabel: "",
                    parentName: null,
                },
            ],
            submit: "Create note",
            cancel: "Cancel",
            url: "/notes",
            draftUrl: null,
            draftingOff: null,
        };
        const props = listPageLayout({
            title: "Notes",
            items: [...rows],
            actions: { primary: action, secondary: [] },
            forms: [form],
            ...notices,
        });
        const view = mount(hosted(ListPage), { attachTo: document.body, props });

        expect(document.body.querySelector("[data-creation-form]")).toBeNull();
        await view.get("[data-page-primary] button, [data-page-primary]").trigger("click");

        expect(document.body.querySelector("[data-creation-form]")).not.toBeNull();

        const cancel = [...document.body.querySelectorAll("button")].find(
            (button) => button.textContent?.trim() === "Cancel",
        );
        cancel?.click();
        await flushPromises();
        expect(document.body.querySelector("[data-creation-form]")).toBeNull();
    });
});

describe("ListPageLayout search", () => {
    it("shows the search field, and the no-match state with Clear search when nothing matches", () => {
        const search = {
            label: "Search notes",
            words: "socket",
            noMatch: "No notes match",
            clearLabel: "Clear search",
            parameter: "search",
            href: "/notes",
        };
        const view = mount(hosted(ListPage), { props: listPageLayout({ items: [], search }) });

        expect(view.find("[data-list-search]").exists()).toBe(true);
        expect(view.get("[data-list-page-no-match]").text()).toContain("No notes match");
    });

    it("marks the list's empty space with the page's menu, and leaves the reader and the rows their own", () => {
        const menu = { key: "page", subject: "/rows", forms: [], groups: [] };
        const props = listPageLayout({
            menu,
            items: [{ ...rows[0]!, contextMenu: "record/note:1" }],
            slotComponent: { owner: null, path: "components/feedback/EmptyState" },
        });
        const view = mount(hosted(ListPage), { props });
        const pageMark = view.get("[data-list-page] [data-context-menu^='instance/']");

        expect(pageMark.find("[data-list-page-row]").attributes("data-context-menu")).toBe("record/note:1");
        expect(view.find("[data-reader] [data-context-menu^='instance/']").exists()).toBe(false);
    });

    it("leaves a page without actions unmarked, so the browser keeps its own menu", () => {
        const view = mount(hosted(ListPage), { props: listPageLayout({ items: [...rows] }) });

        expect(view.find("[data-context-menu^='instance/']").exists()).toBe(false);
    });
});
