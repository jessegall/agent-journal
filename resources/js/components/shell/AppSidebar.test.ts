// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { defineComponent, h, reactive } from "vue";
import { describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import type { NavigationItemData } from "@/generated/types/all";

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
        navigation: { items: [], groups: [] } as {
            items: NavigationItemData[];
            groups: { key: string; label: string }[];
        },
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

describe("the sidebar", () => {
    it("draws the merged navigation as one list without group heads, the foot apart, and the current item", () => {
        page.props.navigation = {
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
                    key: "rules.list",
                    label: "Rules",
                    url: "/rules",
                    group: "web.agents",
                }),
                item({
                    key: "other.list",
                    label: "Rules",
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
            groups: [
                { key: "web.work", label: "Work" },
                { key: "web.agents", label: "Agents" },
                { key: "other.agents", label: "Agents" },
            ],
        };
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

    it("counts the alerts on the journal's health beside the page that holds them", () => {
        page.props.navigation = {
            items: [
                item({ key: "boards.list", label: "Boards", url: "/boards" }),
                item({ key: "settings", label: "Settings", url: "/settings" }),
            ],
            groups: [],
        };

        page.props.health = {
            alerts: [{}, {}],
            near: [{}],
            solved: null,
            href: "http://localhost:54700/settings/health",
        };

        const view = mount(menuHosted(AppSidebar), { props: { shell } });

        expect(view.get('a[href="/settings"] [data-health-count="over"]').text()).toContain("2");
        expect(view.get('a[href="/settings"] [data-health-count="near"]').text()).toContain("1");
        expect(view.find('a[href="/boards"] [data-health-count="over"]').exists()).toBe(false);

        page.props.health = null;
    });

    it("leaves out a page kept for the command palette alone", () => {
        page.props.navigation = {
            items: [
                item({ key: "web.home", label: "Home", url: "/", icon: "home" }),
                item({
                    key: "rules.list",
                    label: "Rules",
                    url: "/rules",
                    isInSidebar: false,
                }),
            ],
            groups: [],
        };
        page.props.navigationCurrent = ["web.home"];

        const view = mount(menuHosted(AppSidebar), { props: { shell } });

        expect(view.find('a[href="/"]').exists()).toBe(true);
        expect(view.find('a[href="/rules"]').exists()).toBe(false);
    });

    it("is 216 px wide, marks the current page with a bar as well as its colour, and folds to a 48 px rail", async () => {
        page.props.navigation = {
            items: [
                item({ key: "boards.list", label: "Boards", url: "/boards" }),
                item({ key: "rules.list", label: "Rules", url: "/rules" }),
            ],
            groups: [],
        };
        page.props.navigationCurrent = ["boards.list"];

        const view = mount(menuHosted(AppSidebar), { props: { shell }, global: { stubs: { Teleport: true } } });

        expect(view.get("aside").classes()).toContain("w-54");
        expect(view.get('a[aria-current="page"]').classes()).toContain("bg-sel");
        expect(view.findAll("[data-current-marker]")).toHaveLength(1);
        expect(view.get('a[href="/rules"]').find("[data-current-marker]").exists()).toBe(false);

        await view.get('button[aria-label="Collapse sidebar"]').trigger("click");

        expect(view.get("aside").classes()).toContain("w-12");
        await view.get('button[aria-label="Expand sidebar"]').trigger("click");
        view.unmount();
    });

    it("opens the account menu from the sidebar with the version at its top right and sign out in it", async () => {
        const view = mount(menuHosted(AppSidebar), { props: { shell }, global: { stubs: { Teleport: true } } });
        const account = view.get('button[aria-label="Account"]');
        expect(account.text()).toContain("Sam Rivers");
        expect(view.find('[role="menu"]').exists()).toBe(false);
        expect(view.find("[data-installed-version]").exists()).toBe(false);

        await account.trigger("click");
        const menu = view.get('[role="menu"]');
        expect(view.get("[data-installed-version]").text()).toBe(page.props.installation.versionLabel);
        expect(menu.get('[role="menuitemradio"][aria-checked="true"]').text()).toBe("System");
        expect(menu.findAll('[role="menuitem"]').map((entry) => entry.text())).toContain("Sign out");
        view.unmount();
    });

    it("draws the icon of a page at 16 px, as the design does", () => {
        page.props.navigation = {
            items: [
                item({
                    key: "boards.list",
                    label: "Boards",
                    url: "/boards",
                    icon: "flag",
                }),
            ],
            groups: [],
        };
        page.props.navigationCurrent = [];

        const icon = mount(menuHosted(AppSidebar), { props: { shell } }).get('a[href="/boards"] svg');

        expect(icon.attributes("style")).toContain("width: 16px");
    });
});
