// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { nextTick } from "vue";
import { describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import { hosted } from "@shared/testing/pageActionHost";
import type { CreationFormData, ListLandingData, ListPageItemData, PageActionData, WayData } from "@/generated/types/core";
import { listPageLayout } from "@shared/testing/listPage";
import { rememberAsked } from "@shared/askedActions";

const visits: string[] = [];
const visitOptions: { only?: string[] }[] = [];
const visitHandlers: Record<string, (event: unknown) => void> = {};

vi.mock("@inertiajs/vue3", () => ({
    useForm: (data: Record<string, string>) => ({ ...data, errors: {}, processing: false, post: () => undefined }),
    setLayoutProps: () => undefined,
    useProp: () => ({ value: { value: null } }),
    usePage: () => ({ props: { shell } }),
    http: { onRequest: () => () => undefined },
    Link: { props: ["href", "only"], template: "<a :href='href' :data-only='(only ?? []).join()'><slot /></a>" },
    router: {
        get: (url: string, _data: unknown, options: { only?: string[] }) => {
            visits.push(url);
            visitOptions.push(options);
        },
        visit: (url: string) => visits.push(url),
        on: (name: string, handler: (event: unknown) => void) => {
            visitHandlers[name] = handler;

            return () => undefined;
        },
    },
}));

const { default: ListPage } = await import("./ListPageLayout.vue");

const rows: ListPageItemData[] = [
    {
        key: "agent",
        image: null,
        label: "Agent",
        line: "Talks with you",
        href: "/agents/first",
        icon: "agents",
        iconStatus: null,
        iconStatusLabel: null,
        driverMark: null,
        detail: null,
        tag: null,
        isUnread: false,
        lineType: null,
        section: null,
        ownerGroup: null,
        sharedWith: null,
        contextMenu: null,
        actions: [],
    },
    {
        image: null,
        key: "child",
        label: "StartedAgent",
        line: "Reads only",
        href: "/agents/second",
        icon: "agents",
        iconStatus: "failed",
        iconStatusLabel: "Failed",
        driverMark: null,
        detail: null,
        tag: null,
        isUnread: false,
        lineType: null,
        section: null,
        ownerGroup: null,
        sharedWith: null,
        contextMenu: null,
        actions: [],
    },
];

const notices = {
    empty: { icon: "agents", title: "No agents", text: "Agents show here." },
} as const;

const landing: ListLandingData = {
    sections: [{ title: "Working now", lines: [{ text: "Ada" }], count: 1 }],
};

const FILTERS = [
    { label: "All", href: "/agents", isCurrent: true },
    { label: "Mine", href: "/agents?filter=mine", isCurrent: false },
];

describe("ListPageLayout", () => {
    it("draws the layout a page object sends: rows with icon, mark and line, actions and filters", async () => {
        const props = listPageLayout({
            title: "Agents",
            items: [...rows],
            selectedKey: "child",
            actions: {
                primary: {
                    label: "Add agent",
                    icon: null,
                    href: null,
                    dialog: { key: "agent", recordId: null, component: null },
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
                            adds: null,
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
                    adds: null,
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
                            adds: null,
                            key: null,
                        },
                    ],
                },
            },
            filters: FILTERS,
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
        expect(drawn[1]?.get("[data-icon-corner]").attributes("aria-label")).toBe("Failed");
        expect(view.get("[data-list-landing]").text()).toContain("Working now");

        await view.get("[data-page-primary-options] button").trigger("click");
        expect(view.find("[data-page-primary-options]").exists()).toBe(true);
        view.unmount();
    });

    it("draws only the empty state with the page's action while the list holds nothing at all", () => {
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
            adds: null,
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
            adds: null,
            key: null,
        };
        const actions = { primary, secondary: [] };
        const filters = [{ label: "Mine", href: "/agents?filter=mine", isCurrent: true }];
        const view = mount(hosted(ListPage), {
            props: listPageLayout({ ...notices, actions, filters, isBlank: true }),
        });

        expect(view.find("[data-list-page-blank] [data-list-page-items]").exists()).toBe(false);
        expect(view.find("[data-list-page-empty] [data-page-primary-options]").exists()).toBe(false);
        expect(view.find("[data-page-filters]").exists()).toBe(false);
        expect(view.find("[data-list-landing]").exists()).toBe(false);
    });

    it("shows no start panel and no search beside a list that has no records at all", () => {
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
        expect(view.get("h1").text()).toBe("Rows");
        expect(view.get("[data-list-page-empty]").text()).toContain("No agents");
        expect(view.find('button[aria-label="Search agents"]').exists()).toBe(false);
    });

    it("shows a card for each way to add, beside the list and in the middle while it holds nothing", () => {
        const action = { label: "New agent", icon: null, href: "/agents/new" } as unknown as WayData["action"];
        const landingCards: WayData[] = [{ icon: "agents", title: "New agent", line: "Starts a chat", action }];
        const filled = { ...notices, items: [...rows], landing, landingCards };
        const beside = mount(hosted(ListPage), { props: listPageLayout(filled) });
        const blank = mount(hosted(ListPage), {
            props: listPageLayout({ ...notices, isBlank: true, landing, landingCards }),
        });

        expect(beside.get("[data-list-landing]").text()).toContain("Starts a chat");
        expect(blank.get("[data-list-page-empty]").text()).toContain("Starts a chat");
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
        const pageProps = { landing: { ...landing, line: "3 to review" }, cards: [] };
        const view = mount(hosted(ListPage), {
            props: { ...listPageLayout({ ...notices, isBlank: true, slotComponent }), pageProps },
        });
        await vi.dynamicImportSettled();
        await flushPromises();

        expect(view.get("[data-list-landing]").text()).toContain("3 to review");
        expect(view.find("[data-list-page-empty]").exists()).toBe(true);
    });

    it("closes the reader as soon as a visit back to the list alone starts", async () => {
        const slotComponent = { owner: null, path: "components/list/ListLanding" };
        const pageProps = { landing: { ...landing, line: "3 to review" }, cards: [] };
        const view = mount(hosted(ListPage), {
            props: { ...listPageLayout({ ...notices, items: [...rows], landing, slotComponent }), pageProps },
        });
        await vi.dynamicImportSettled();
        await flushPromises();

        const url = new URL("/rows", window.location.origin);
        const visit = {
            id: "v1",
            only: [],
            except: [],
            reset: [],
            method: "get",
            prefetch: false,
            preserveState: false,
            url,
        };
        visitHandlers.start?.({ detail: { visit } });
        await nextTick();

        expect(view.get("[data-list-landing]").text()).toContain("Working now");
        expect(view.text()).not.toContain("3 to review");
    });

    it("closes the reader as soon as its own record is asked to be deleted", async () => {
        const slotComponent = { owner: null, path: "components/list/ListLanding" };
        const pageProps = { landing: { ...landing, line: "3 to review" }, cards: [] };
        const view = mount(hosted(ListPage), {
            props: {
                ...listPageLayout({ ...notices, items: [...rows], landing, slotComponent, selectedKey: "agent" }),
                pageProps,
            },
        });
        await vi.dynamicImportSettled();
        await flushPromises();

        const deleting = { label: "Delete", href: "/actions/ClearRowCommand", method: "post", removes: "agent" };
        const { onFinish } = rememberAsked(deleting as unknown as PageActionData);
        await nextTick();

        expect(view.get("[data-list-landing]").text()).toContain("Working now");
        expect(view.text()).not.toContain("3 to review");

        onFinish?.({} as never);
    });

    it("keeps the start panel it was sent for the moment a record closes, and the reader when it was sent none", async () => {
        const slotComponent = { owner: null, path: "components/list/ListLanding" };
        const pageProps = { landing: { ...landing, line: "3 to review" }, cards: [] };
        const list = { ...notices, items: [...rows] };
        const opened = { ...listPageLayout({ ...list, slotComponent, selectedKey: "agent" }), pageProps };
        const deleting = { label: "Delete", href: "/actions/ClearRowCommand", method: "post", removes: "agent" };
        const fromList = mount(hosted(ListPage), { props: { ...listPageLayout({ ...list, landing }), pageProps } });
        const direct = mount(hosted(ListPage), { props: opened });

        await fromList.setProps(opened);
        await vi.dynamicImportSettled();
        await flushPromises();

        expect(fromList.text()).toContain("3 to review");

        const { onFinish } = rememberAsked(deleting as unknown as PageActionData);
        await nextTick();

        expect(fromList.text()).not.toContain("3 to review");
        expect(fromList.get("[data-list-landing]").text()).toContain("Working now");
        expect(direct.text()).toContain("3 to review");

        onFinish?.({} as never);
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
            pills: [],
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
            adds: null,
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
        const view = mount(hosted(ListPage), {
            props: listPageLayout({ ...notices, items: [...rows], filters: FILTERS }),
        });

        await view.get("[data-page-filters] button").trigger("click");
        await view.findAll("[data-page-filters] [role='menuitemradio']")[1]!.trigger("click");

        expect(visits).toContain("/agents?filter=mine");
        expect(visitOptions.at(-1)?.only).toEqual(["results", "filters"]);
    });

    it("opens the creation form an action names, and closes it on cancel", async () => {
        const action = {
            label: "New note",
            icon: null,
            href: null,
            dialog: { key: "notes.create", recordId: null, component: null },
            options: [],
            isDrafted: false,
            optionsLabel: null,
            only: [],
            method: "get" as const,
            confirm: null,
            isDownload: false,
            isDangerous: false,
            disabledReason: null,
            adds: null,
            key: null,
        };
        const form: CreationFormData = {
            dialog: { key: "notes.create", recordId: null, component: null },
            title: "New note",
            isDangerous: false,
            fields: [
                {
                    name: "title",
                    label: "Title",
                    type: "text",
                    placeholder: "Description",
                    value: "",
                    options: [],
                    chosen: [],
                    hint: "",
                    parentName: null,
                    component: null,
                    enabledWhile: null,
                },
            ],
            submit: "Create note",
            cancel: "Cancel",
            url: "/notes",
            draftUrl: null,
            description: null,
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
            items: [{ ...rows[0]!, contextMenu: { mark: "record/note:1" } }],
            slotComponent: { owner: null, path: "components/feedback/EmptyState" },
        });
        const view = mount(hosted(ListPage), { props });
        const pageMark = view.get("[data-list-pane] [scroll-region] [data-context-menu^='instance/']");

        expect(pageMark.find("[data-list-page-row]").attributes("data-context-menu")).toBe("record/note:1");
        expect(view.find("[data-reader] [data-context-menu^='instance/']").exists()).toBe(false);
    });

    it("leaves a page without actions unmarked, so the browser keeps its own menu", () => {
        const view = mount(hosted(ListPage), { props: listPageLayout({ items: [...rows] }) });

        expect(view.find("[data-context-menu^='instance/']").exists()).toBe(false);
    });
});
