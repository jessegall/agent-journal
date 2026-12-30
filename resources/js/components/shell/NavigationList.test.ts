// @vitest-environment happy-dom
import { mount, type VueWrapper } from "@vue/test-utils";
import { defineComponent, h, reactive } from "vue";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { NavigationCountData, NavigationItemData, NavigationPlaceData, NavigationRowData } from "@/generated/types/all";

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
        navigationCounts: {} as Record<string, NavigationCountData>,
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
const { useShellOverlays } = await import("@/composables/useShellOverlays");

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

function row(name: string, count: number | null, fields: Partial<NavigationRowData> = {}): NavigationRowData {
    const url = `/shelves/${name.toLowerCase()}`;

    return { label: name, icon: "layers", url, count, rows: [], mark: null, hint: null, ...fields };
}

/** The shelves with two boxes under the northern one. */
function withBoxes(): void {
    const boxes = [row("Lamps", 2, { mark: "queued", hint: "Waiting in a queue" }), row("Ropes", null)];

    page.props.navigationRows = {
        "store.shelves": [row("North", null, { rows: boxes, mark: "running", hint: "Running" })],
    };
}

describe("the pages of the sidebar", () => {
    it("has the Spotlight below the pages at the bottom, with its keys, which opens it", async () => {
        page.props.navigation.items = [{ ...item("help", "Help"), isAtBottom: true }];

        const view = mount(NavigationList, { props: { isMini: false } });
        const spotlight = view.get("[data-spotlight-row]");

        expect(spotlight.text()).toContain("Spotlight");
        expect(spotlight.get("kbd").text()).toBe("Ctrl K");
        expect(view.text().indexOf("Help")).toBeLessThan(view.text().indexOf("Spotlight"));

        await spotlight.trigger("click");

        expect(useShellOverlays().isSearchOpen.value).toBe(true);
        useShellOverlays().isSearchOpen.value = false;
    });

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
        page.props.navigationCounts = {};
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

    it("folds the rows under a row with the arrow beside it, which the browser keeps", async () => {
        withBoxes();

        const view = mount(NavigationList, { props: { isMini: false } });
        const arrow = view.get("[data-navigation-fold]");

        expect(arrow.attributes("aria-expanded")).toBe("false");
        expect(view.text()).not.toContain("Lamps");

        await arrow.trigger("click");

        expect(arrow.attributes("aria-expanded")).toBe("true");
        expect(view.text()).toContain("Lamps");
        view.unmount();

        const again = mount(NavigationList, { props: { isMini: false } });

        await again.vm.$nextTick();
        expect(again.get("[data-navigation-fold]").attributes("aria-expanded")).toBe("true");
    });

    /** Three levels: the group More, a domain in it and the roles of the domain, with a domain beside it. */
    function withThreeLevels(): void {
        page.props.navigation.groups = [{ key: "more", label: "More", icon: "book" }];
        page.props.navigation.places = [{ key: "store.shelves", group: "more", holdsRows: true }];
        page.props.navigationRows = {
            "store.shelves": [
                row("Marketing", null, { rows: [row("Writers", null)] }),
                row("Finance", null, { rows: [row("Payers", null)] }),
            ],
        };
    }

    async function visit(view: VueWrapper, url: string): Promise<void> {
        page.url = url;
        await view.vm.$nextTick();
    }

    function shownRows(view: VueWrapper): string[] {
        return view.findAll("[data-navigation-row]").map((entry) => entry.text());
    }

    function arrowOf(view: VueWrapper, name: string) {
        return view.get(`[data-navigation-fold][aria-label="${name}"]`);
    }

    it("opens what holds the open page, at every level, and closes it again elsewhere", async () => {
        withThreeLevels();
        const view = mount(NavigationList, { props: { isMini: false } });

        expect(shownRows(view)).toEqual([]);

        await visit(view, "/shelves/finance");
        expect(shownRows(view)).toEqual(["Marketing", "Finance", "Payers"]);

        await visit(view, "/shelves/writers/edit");
        expect(shownRows(view)).toEqual(["Marketing", "Writers", "Finance"]);

        await visit(view, "/chats");
        expect(shownRows(view)).toEqual([]);
        view.unmount();
    });

    it("keeps open what the arrow opened, until a second press", async () => {
        withThreeLevels();
        page.url = "/shelves/marketing";
        const view = mount(NavigationList, { props: { isMini: false } });

        await arrowOf(view, "Finance").trigger("click");
        await view.get("[data-navigation-group]").trigger("click");
        await view.get("[data-navigation-group]").trigger("click");
        await visit(view, "/chats");

        expect(shownRows(view)).toEqual(["Marketing", "Finance", "Payers"]);
        view.unmount();

        const again = mount(NavigationList, { props: { isMini: false } });
        expect(shownRows(again)).toEqual(["Marketing", "Finance", "Payers"]);

        await arrowOf(again, "Finance").trigger("click");
        expect(shownRows(again)).toEqual(["Marketing", "Finance"]);

        await again.get("[data-navigation-group]").trigger("click");
        expect(shownRows(again)).toEqual([]);
        again.unmount();
    });

    it("stays closed by its arrow while the user is in it, and opens on coming in again", async () => {
        withThreeLevels();
        page.url = "/shelves/finance";
        const view = mount(NavigationList, { props: { isMini: false } });

        await arrowOf(view, "Finance").trigger("click");
        await visit(view, "/shelves/payers");
        expect(shownRows(view)).toEqual(["Marketing", "Finance"]);

        await visit(view, "/chats");
        await visit(view, "/shelves/payers");
        expect(shownRows(view)).toEqual(["Marketing", "Finance", "Payers"]);

        await arrowOf(view, "Finance").trigger("click");
        await view.findAll("[data-navigation-row]")[1].trigger("click");
        expect(shownRows(view)).toEqual(["Marketing", "Finance", "Payers"]);
        view.unmount();
    });

    it("closes nothing above a pressed row until the mouse leaves the menu", async () => {
        withThreeLevels();
        page.url = "/shelves/marketing";
        const view = mount(NavigationList, { props: { isMini: false } });

        await view.findAll("[data-navigation-row]")[2].trigger("click", { detail: 1 });
        await visit(view, "/shelves/finance");
        expect(shownRows(view)).toEqual(["Marketing", "Writers", "Finance", "Payers"]);

        await view.get("nav").trigger("pointerleave");
        expect(shownRows(view)).toEqual(["Marketing", "Finance", "Payers"]);
        view.unmount();
    });

    it("opens the row whose row below is the open page, and marks only that one", async () => {
        withBoxes();
        page.url = "/shelves/lamps";

        const view = mount(NavigationList, { props: { isMini: false } });
        await view.vm.$nextTick();

        expect(view.findAll('[aria-current="page"]').map((entry) => entry.text())).toEqual([
            "Lamps2Waiting in a queue",
        ]);
    });

    it("shows the mark, the number and the words of a row, and no arrow without rows below", () => {
        withBoxes();

        const view = mount(NavigationList, { props: { isMini: false } });
        const north = view.get("[data-navigation-row]");

        expect(north.find('[data-row-mark="running"]').exists()).toBe(true);
        expect(north.attributes("title")).toBe("Running");
        expect(north.text()).toBe("NorthRunning");

        page.props.navigationRows = { "store.shelves": [row("South", null)] };
        const bare = mount(NavigationList, { props: { isMini: false } });

        expect(bare.find("[data-navigation-fold]").exists()).toBe(false);
        expect(bare.find("[data-tab-count]").exists()).toBe(false);
    });

    it("shows the number behind a page, in colour when it waits on the user, with its words", () => {
        page.props.navigationCounts = {
            chats: { count: 3, waitsOnViewer: true, hint: "3 wait for you" },
            shelves: { count: 24, waitsOnViewer: false, hint: null },
        };

        const view = mount(NavigationList, { props: { isMini: false } });
        const [chats] = view.findAll("a");

        expect(chats.get("[data-waiting-count]").text()).toBe("33 wait for you");
        expect(chats.attributes("title")).toBe("3 wait for you");
        expect(view.findAll("[data-tab-count]").map((entry) => entry.text())).toContain("24");
    });
});
