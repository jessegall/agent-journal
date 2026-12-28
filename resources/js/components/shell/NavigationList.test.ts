// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { defineComponent, h, reactive } from "vue";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { NavigationItemData, NavigationPlaceData, NavigationRowData } from "@/generated/types/all";

const page = reactive({
    url: "/chats",
    props: {
        navigation: { items: [], groups: [], places: [] } as {
            items: NavigationItemData[];
            groups: { key: string; label: string; icon: string | null }[];
            places: NavigationPlaceData[];
        },
        navigationCurrent: [] as string[],
        navigationRows: {} as Record<string, NavigationRowData[]>,
    },
});

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => page,
    Link: defineComponent({
        props: { href: { type: String, required: true } },
        setup(props, { slots, attrs }) {
            return () => h("a", { ...attrs, href: props.href }, slots.default?.());
        },
    }),
}));

const { default: NavigationList } = await import("./NavigationList.vue");

function item(key: string, label: string): NavigationItemData {
    return {
        key,
        label,
        children: [],
        isAtBottom: false,
        isCounted: false,
        isInSidebar: true,
        icon: "book",
        url: `/${key}`,
        entryUrl: `/${key}`,
        group: "main",
    };
}

function row(name: string, count: number | null): NavigationRowData {
    return { label: name, icon: "layers", url: `/shelves/${name.toLowerCase()}`, count };
}

describe("the pages of the sidebar", () => {
    beforeEach(() => {
        window.localStorage.clear();
        page.url = "/chats";
        page.props.navigation = {
            items: [item("chats", "Chats"), item("shelves", "All shelves")],
            groups: [{ key: "store", label: "Store", icon: null }],
            places: [
                { key: "chats", group: "main", holdsRows: false },
                { key: "store.shelves", group: "store", holdsRows: true },
                { key: "shelves", group: "store", holdsRows: false },
            ],
        };
        page.props.navigationCurrent = ["chats"];
        page.props.navigationRows = { "store.shelves": [row("North", 3), row("South", null)] };
    });

    it("draws the rows of records at their place under the heading, each with its number", () => {
        const view = mount(NavigationList, { props: { isMini: false } });
        const texts = view.findAll("a, [data-navigation-group]").map((entry) => entry.text());

        expect(texts).toEqual(["Chats", "Store", "North3", "South", "All shelves"]);
        expect(view.findAll("[data-navigation-section]")).toHaveLength(1);
    });

    it("changes the number of a row when a new one arrives", async () => {
        const view = mount(NavigationList, { props: { isMini: false } });

        page.props.navigationRows = { "store.shelves": [row("North", 4)] };
        await view.vm.$nextTick();

        expect(view.findAll("[data-navigation-row]").map((entry) => entry.text())).toEqual(["North4"]);
    });

    it("marks the row of the open record, and not the page it belongs to", async () => {
        page.url = "/shelves/north/boxes";
        page.props.navigationCurrent = ["shelves"];

        const view = mount(NavigationList, { props: { isMini: false } });

        expect(view.findAll('[aria-current="page"]').map((entry) => entry.text())).toEqual(["North3"]);

        page.url = "/shelves";
        await view.vm.$nextTick();

        expect(view.findAll('[aria-current="page"]').map((entry) => entry.text())).toEqual(["All shelves"]);
    });

    it("leaves out a heading under which nothing stands", async () => {
        page.props.navigation.places = page.props.navigation.places.slice(0, 2);
        page.props.navigationRows = { "store.shelves": [] };

        const view = mount(NavigationList, { props: { isMini: false } });

        expect(view.find("[data-navigation-group]").exists()).toBe(false);
        expect(view.findAll("[data-navigation-section]")).toHaveLength(0);
    });
});
