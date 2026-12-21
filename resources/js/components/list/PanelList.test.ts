// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { nextTick } from "vue";
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import type { ListItemGroupData, PanelItemData } from "@/generated/types/core";

let url = "/list";

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: {}, url }),
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));

const { default: PanelList } = await import("./PanelList.vue");

const STARTED: ListItemGroupData = { key: "started", label: "Started", isFolded: false };
const COMPLETED: ListItemGroupData = { key: "completed", label: "Completed", isFolded: true };

function itemIn(group: ListItemGroupData | null, key: string): PanelItemData {
    return {
        key,
        label: key,
        line: null,
        href: `/list/${key}`,
        icon: "todos",
        iconStatus: null,
        iconStatusLabel: null,
        isUnread: false,
        lineType: null,
        section: null,
        contextMenu: null,
        actions: [],
        group,
        note: null,
        setting: null,
        complexity: null,
    };
}

function draw(items: PanelItemData[]) {
    return mount(PanelList, { props: { items }, attachTo: document.body });
}

function keysOf(view: ReturnType<typeof draw>): (string | undefined)[] {
    return view.findAll("[data-panel-item]").map((item) => item.attributes("data-panel-item"));
}

beforeEach(() => {
    vi.useFakeTimers({ toFake: ["setTimeout", "clearTimeout", "requestAnimationFrame"] });
    url = `/list/${Math.random()}`;
});

afterEach(() => {
    vi.useRealTimers();
    document.body.innerHTML = "";
    localStorage.clear();
});

it("folds the group that has ended behind its count until it is pressed", async () => {
    const view = draw([itemIn(STARTED, "one"), itemIn(COMPLETED, "two"), itemIn(COMPLETED, "three")]);
    const heads = view.findAll("[data-list-group]");

    expect(heads.map((head) => head.get("[data-list-group-count]").text())).toEqual(["1", "2"]);
    expect(keysOf(view)).toEqual(["one"]);

    await heads[1].trigger("click");

    expect(keysOf(view)).toEqual(["one", "two", "three"]);
});

it("folds any group and keeps it folded in the same panel of another chat", async () => {
    url = "/chats/one/tasks";

    const view = draw([itemIn(STARTED, "one"), itemIn(COMPLETED, "two")]);

    await view.findAll("[data-list-group]")[0].trigger("click");

    expect(keysOf(view)).toEqual([]);

    view.unmount();
    url = "/chats/two/tasks";

    const other = draw([itemIn(STARTED, "three"), itemIn(COMPLETED, "four")]);

    await nextTick();

    expect(keysOf(other)).toEqual([]);
});

it("opens the fold while nothing else is there", () => {
    expect(keysOf(draw([itemIn(COMPLETED, "one")]))).toEqual(["one"]);
});

it("shows a long group in parts", async () => {
    const view = draw(Array.from({ length: 25 }, (_, index) => itemIn(COMPLETED, `item-${index}`)));

    expect(keysOf(view)).toHaveLength(20);

    await view.get("[data-panel-list-older]").trigger("click");

    expect(keysOf(view)).toHaveLength(25);
});

it("lets an item rest in its old group for a moment after its status changed", async () => {
    const view = draw([itemIn(STARTED, "one"), itemIn(STARTED, "two")]);

    await view.setProps({ items: [itemIn(STARTED, "two"), itemIn(COMPLETED, "one")] });

    expect(keysOf(view)).toEqual(["one", "two"]);

    vi.runAllTimers();
    await nextTick();

    expect(keysOf(view)).toEqual(["two"]);
});

it("selects and focuses the item it was left by", async () => {
    const items = [itemIn(null, "one"), itemIn(null, "two")];
    const left = draw(items);

    await left.get('[data-panel-item="two"]').trigger("click");
    left.unmount();

    const view = draw(items);
    await nextTick();
    vi.runAllTimers();

    expect(view.get("[data-selected]").text()).toBe("two");
    expect(document.activeElement?.getAttribute("href")).toBe("/list/two");
});
