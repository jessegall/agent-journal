// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { ListSectionData } from "@generated/types/core";
import type { PluginListItemData } from "@generated/types/plugins";
import { listPageLayout } from "@shared/testing/listPage";
import { hosted } from "@shared/testing/pageActionHost";
import { shell } from "@shared/testing/shellTesting";
import { menuTargetOf } from "@shared/menuTarget";

vi.mock("@inertiajs/vue3", () => ({
    useForm: (data: Record<string, string>) => ({ ...data, errors: {}, processing: false, post: () => undefined }),
    setLayoutProps: () => undefined,
    useProp: () => ({ value: { value: null } }),
    usePage: () => ({ props: { shell }, flash: {} }),
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    router: { get: () => undefined, visit: () => undefined, reload: () => undefined, on: () => () => undefined },
}));

const { default: PluginsPage } = await import("./Index.vue");

const SECTIONS: ListSectionData[] = [
    {
        key: "needs_you",
        label: "Needs you",
        total: 1,
        isRest: false,
        isFolding: false,
        isFolded: false,
        hiddenGroupCount: 0,
    },
    {
        key: "installed",
        label: "Installed",
        total: 1,
        isRest: false,
        isFolding: false,
        isFolded: false,
        hiddenGroupCount: 0,
    },
];

const SEARCH = {
    label: "Search the plugins",
    words: "",
    parameter: "search",
    href: "/plugins",
    noMatch: "No plugins match",
    clearLabel: "Clear search",
};

/** One plugin of the list, in the section. */
function plugin(label: string, section: string, step: PluginListItemData["step"] = null): PluginListItemData {
    return {
        image: null,
        key: label,
        label,
        line: "Included",
        icon: "plug",
        iconStatus: null,
        iconStatusLabel: null,
        driverMark: null,
        detail: null,
        tag: null,
        contextMenu: null,
        actions: [],
        href: `/plugins/${label}`,
        isUnread: false,
        lineType: null,
        section,
        ownerGroup: null,
        sharedWith: null,
        version: "1.0.0",
        projects: "1 project",
        state: { label: "Passed", tone: "good" },
        step,
        updateLabel: null,
    };
}

/** The page with the items, for an owner unless told otherwise. */
function page(items: PluginListItemData[], given: Record<string, unknown> = {}) {
    const layout = listPageLayout({
        title: "Plugins",
        search: SEARCH,
        sections: SECTIONS,
        isBlank: items.length === 0,
    });

    return mount(hosted(PluginsPage), {
        props: {
            ...layout,
            results: { ...layout.results, items, total: items.length },
            isOwner: true,
            ownerName: null,
            included: [],
            stageHref: "/plugins/releases",
            addHref: "/plugins/add",
            ...given,
        },
    });
}

describe("The Plugins page", () => {
    it("draws the plugins in columns under their sections, with the search and the way to add one", () => {
        const step = { label: "Review", href: "/plugins/waiting/review" };
        const view = page([plugin("waiting", "needs_you", step), plugin("ready", "installed")]);

        const sections = view.findAll("section[aria-label]");

        expect(sections.map((section) => section.attributes("aria-label"))).toEqual(["Needs you", "Installed"]);
        expect(sections[0]!.findAll("[data-plugin-row] a").map((link) => link.attributes("href"))).toEqual([
            "/plugins/waiting",
            "/plugins/waiting/review",
        ]);
        expect(view.get("[data-list-header]").find("a[href='/plugins/add']").exists()).toBe(true);
        expect(view.find("[aria-label='Search the plugins']").exists()).toBe(true);
    });

    it("opens the menu of the plugin on a right click anywhere on its row", () => {
        const view = page([{ ...plugin("Rules", "installed"), contextMenu: { mark: "plugins.plugin/one" } }]);
        const words = view.get("[data-plugin-row] a span span");

        expect(menuTargetOf(words.element).mark).toBe("plugins.plugin/one");
        expect(menuTargetOf(view.get("[data-plugin-row]").element).mark).toBe("plugins.plugin/one");
    });

    it("offers the way to add one while there is none, and no search", () => {
        const view = page([]);

        expect(view.get("[data-plugins-empty]").find("a[href='/plugins/add']").exists()).toBe(true);
        expect(view.find("[aria-label='Search the plugins']").exists()).toBe(false);
        expect(view.find("[data-list-page-empty]").exists()).toBe(false);
    });

    it("tells someone who does not own the journal who does", () => {
        const view = page([], { isOwner: false, ownerName: "Ada" });

        expect(view.get("[data-plugins-closed]").text()).toContain("Ada");
        expect(view.find("a[href='/plugins/add']").exists()).toBe(false);
    });
});
