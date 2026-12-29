// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { defineComponent, h, reactive } from "vue";
import { describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import type { NavigationData, NavigationItemData } from "@/generated/types/all";

const page = reactive({
    url: "/boards?state=open",
    props: {
        shell,
        viewer: { type: "owner", name: "Sam Rivers", canShare: true },
        installation: {
            name: "Journal",
            version: "6",
            versionLabel: "Version 6",
            host: "journal.example.com",
            isHosted: true,
            isDevelopment: false,
        },
        navigation: { items: [], groups: [], places: [] } as NavigationData,
        navigationRows: {},
        navigationCounts: {},
        navigationCurrent: [] as string[],
        health: null as object | null,
    },
});

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => page,
    router: { visit: vi.fn(), reload: vi.fn() },
    Form: defineComponent({
        setup(_props, { attrs, slots }) {
            return () => h("form", attrs, slots.default?.());
        },
    }),
    Link: defineComponent({
        props: { href: { type: String, required: true } },
        setup(props, { slots, attrs }) {
            return () => h("a", { ...attrs, href: props.href }, slots.default?.());
        },
    }),
}));

const { default: AppSidebar } = await import("./AppSidebar.vue");
const { menuHosted } = await import("@shared/testing/pageActionHost");

function item(fields: Partial<NavigationItemData> & Pick<NavigationItemData, "key" | "label">): NavigationItemData {
    return {
        children: [],
        isAtBottom: false,
        isCounted: false,
        isInSidebar: true,
        icon: "home",
        url: "/",
        entryUrl: fields.url ?? "/",
        group: "",
        ...fields,
    };
}

/** The navigation with a place for each of its pages that stands among the others in the sidebar. */
function placed({ items, groups }: Omit<NavigationData, "places">): NavigationData {
    const shown = items.filter(({ isInSidebar, isAtBottom }) => isInSidebar && !isAtBottom);

    return { items, groups, places: shown.map(({ key, group }) => ({ key, group, holdsRows: false })) };
}

describe("the sidebar", () => {
    it("draws the merged navigation as one list without group heads, the foot apart, and the current item", () => {
        page.props.navigation = placed({
            items: [
                item({ key: "web.home", label: "Home", url: "/", icon: "home" }),
                item({
                    key: "boards.list",
                    label: "Boards",
                    url: "/boards",
                    group: "web.work",
                    children: [
                        item({
                            key: "boards.open",
                            label: "Open",
                            url: "/boards?state=open",
                            isCounted: true,
                        }),
                        item({
                            key: "boards.waiting",
                            label: "Waiting",
                            url: "/boards?state=waiting",
                            isCounted: true,
                        }),
                    ],
                }),
                item({
                    key: "notes.list",
                    label: "Notes",
                    url: "/notes",
                    group: "web.agents",
                }),
                item({
                    key: "other.list",
                    label: "Notes",
                    url: "/other",
                    group: "other.agents",
                }),
                item({
                    key: "help.page",
                    label: "Help",
                    url: "/help",
                    isAtBottom: true,
                }),
            ],
            groups: [],
        });
        page.props.navigationCurrent = ["boards.list", "boards.open"];

        const view = mount(menuHosted(AppSidebar), { props: { shell } });
        const headings = view
            .find("aside")
            .findAll("h2")
            .map((heading) => heading.text());

        expect(headings).toEqual([]);
        expect(view.find('[aria-current="page"]').attributes("href")).toBe("/boards?state=open");
        expect(view.find('a[href="/boards?state=waiting"]').text()).toBe("Waiting");
        expect(view.findAll("nav a").every((link) => link.attributes("prefetch") !== undefined)).toBe(true);
        expect(view.find('nav[aria-label="More pages"]').text()).toContain("Help");
        expect(view.find('nav[aria-label="Pages"]').text()).not.toContain("Help");
    });

    it("draws the pages of a group folded under one row, at the place the server gave them", () => {
        page.props.navigation = placed({
            items: [
                item({ key: "chats.list", label: "Chats", url: "/chats", group: "main" }),
                item({ key: "skills.list", label: "Skills", url: "/skills", group: "org.more" }),
                item({ key: "plugins.list", label: "Plugins", url: "/plugins", group: "org.more" }),
                item({ key: "help.page", label: "Help", url: "/help", isAtBottom: true }),
            ],
            groups: [{ key: "org.more", label: "More", icon: "layers" }],
        });
        page.props.navigationCurrent = ["chats.list"];

        const pages = mount(menuHosted(AppSidebar), { props: { shell } }).get('nav[aria-label="Pages"]');

        expect(pages.findAll("a, [data-navigation-group]").map((row) => row.text())).toEqual(["Chats", "More"]);
        expect(pages.findAll("[data-navigation-section]")).toHaveLength(1);
    });

    it("marks a health near or over its limit at the name, and counts it beside the settings in the menu", async () => {
        const summary = { alerts: [{}, {}], near: [{}], solved: null, href: "http://localhost:54700/settings/health" };
        page.props.health = summary;

        const view = mount(menuHosted(AppSidebar), { props: { shell }, global: { stubs: { Teleport: true } } });

        expect(view.get("[data-health-dot]").attributes("data-health-dot")).toBe("over");

        await view.get('button[aria-label="Journal"]').trigger("click");

        expect(view.get('a[href="/settings"] [data-health-count="over"]').text()).toContain("2");
        expect(view.get('a[href="/settings"] [data-health-count="near"]').text()).toContain("1");
        expect(view.find('a[href="/users"] [data-health-count]').exists()).toBe(false);

        page.props.health = { ...summary, alerts: [] };
        await view.vm.$nextTick();
        expect(view.get("[data-health-dot]").attributes("data-health-dot")).toBe("near");

        page.props.health = null;
        await view.vm.$nextTick();
        expect(view.find("[data-health-dot]").exists()).toBe(false);
        view.unmount();
    });

    it("leaves out a page kept for the command palette alone", () => {
        page.props.navigation = placed({
            items: [
                item({ key: "web.home", label: "Home", url: "/", icon: "home" }),
                item({
                    key: "notes.list",
                    label: "Notes",
                    url: "/notes",
                    isInSidebar: false,
                }),
            ],
            groups: [],
        });
        page.props.navigationCurrent = ["web.home"];

        const view = mount(menuHosted(AppSidebar), { props: { shell } });

        expect(view.find('a[href="/"]').exists()).toBe(true);
        expect(view.find('a[href="/notes"]').exists()).toBe(false);
    });

    it("marks the current page, and folds to a rail that holds the search", async () => {
        page.props.navigation = placed({
            items: [
                item({ key: "boards.list", label: "Boards", url: "/boards" }),
                item({ key: "notes.list", label: "Notes", url: "/notes" }),
            ],
            groups: [],
        });
        page.props.navigationCurrent = ["boards.list"];

        const view = mount(menuHosted(AppSidebar), { props: { shell }, global: { stubs: { Teleport: true } } });

        expect(view.get('a[aria-current="page"]').attributes("href")).toBe("/boards");
        expect(view.get('a[href="/notes"]').attributes("aria-current")).toBeUndefined();
        expect(view.find("nav [data-search-button]").exists()).toBe(false);

        await view.get('button[aria-label="Collapse sidebar"]').trigger("click");

        expect(view.find("nav [data-search-button]").exists()).toBe(true);
        expect(view.get('a[href="/notes"]').attributes("aria-label")).toBe("Notes");
        await view.get('button[aria-label="Expand sidebar"]').trigger("click");
        view.unmount();
    });

    it("shows the whole name of the journal, which opens its menu with who is signed in and the version", async () => {
        const view = mount(menuHosted(AppSidebar), { props: { shell }, global: { stubs: { Teleport: true } } });
        const name = view.get('button[aria-label="Journal"]');

        expect(name.text()).toContain("Journal");
        expect(view.find('[role="menu"]').exists()).toBe(false);

        await name.trigger("click");

        const menu = view.get('[role="menu"]');
        const items = menu.findAll('[role="menuitem"]').map((entry) => entry.text());

        expect(items.slice(0, 2)).toEqual(["Settings", "Users"]);
        expect(items).toContain("Appearance System");
        expect(items.at(-1)).toBe("Sign out");
        expect(menu.get("[data-menu-viewer]").text()).toContain("Sam Rivers");
        expect(menu.get("[data-installed-version]").text()).toBe(page.props.installation.versionLabel);
        view.unmount();
    });

    it("draws the icon of a page at 16 px, as the design does", () => {
        page.props.navigation = placed({
            items: [
                item({
                    key: "boards.list",
                    label: "Boards",
                    url: "/boards",
                    icon: "flag",
                }),
            ],
            groups: [],
        });
        page.props.navigationCurrent = [];

        const icon = mount(menuHosted(AppSidebar), { props: { shell } }).get('a[href="/boards"] svg');

        expect(icon.attributes("style")).toContain("width: 16px");
    });
});
