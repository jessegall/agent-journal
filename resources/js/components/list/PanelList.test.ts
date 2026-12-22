// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { nextTick } from "vue";
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import type { ListItemGroupData, PanelItemData } from "@/generated/types/core";
import { panelHosted, panelViewOptions } from "@shared/testing/panelHost";

let url = "/list";

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { shell }, url }),
    router: { on: () => () => undefined },
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));

vi.mock("@shared/usePageActions", () => ({ useHostedActions: () => ({ choose: vi.fn() }) }));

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
        settings: [],
        number: null,
        facts: null,
    };
}

function settingOf(mark: "priority" | "complexity"): PanelItemData["settings"][number] {
    return { title: mark, mark, choices: [] };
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

it("draws every list in the size the user chose, with the parts chosen for that size", async () => {
    localStorage.setItem("panel-list-size", "compact");
    const item = { ...itemIn(STARTED, "one"), line: "Two minutes ago" };
    const view = mount(panelHosted(PanelList), { props: { items: [item] }, attachTo: document.body });
    await nextTick();

    expect(view.text()).not.toContain("Two minutes ago");
    expect(panelViewOptions().map((option) => option.label)).toEqual(["Size, in every list", "Line under the title"]);

    panelViewOptions()[1].choose("on");
    await nextTick();
    expect(view.text()).toContain("Two minutes ago");

    panelViewOptions()[0].choose("large");
    await nextTick();
    panelViewOptions()[1].choose("off");
    await nextTick();
    expect(view.text()).not.toContain("Two minutes ago");

    panelViewOptions()[0].choose("compact");
    await nextTick();
    expect(view.text()).toContain("Two minutes ago");
    expect(localStorage.getItem("panel-list-size")).toBe("compact");
});

it("offers the priority and the complexity only where an item has them, and hides what is switched off", async () => {
    const item = { ...itemIn(STARTED, "one"), note: "7", settings: [settingOf("complexity"), settingOf("priority")] };
    const view = mount(panelHosted(PanelList), { props: { items: [item] }, attachTo: document.body });
    await nextTick();

    expect(panelViewOptions().map((option) => option.label)).toEqual(["Size, in every list", "Priority", "Complexity"]);
    expect(view.findAll("[data-setting-menu]")).toHaveLength(2);

    panelViewOptions()[1].choose("off");
    panelViewOptions()[2].choose("off");
    await nextTick();
    expect(view.find("[data-setting-menu]").exists()).toBe(false);
});

it("keeps a title on one line, with the whole title under the pointer", () => {
    const view = mount(panelHosted(PanelList), {
        props: { items: [itemIn(STARTED, "one")] },
        attachTo: document.body,
    });

    expect(view.find(".line-clamp-2").exists()).toBe(false);
    expect(view.get("[data-panel-item] [title]").attributes("title")).toBe(itemIn(STARTED, "one").label);
});

it("draws its rows without a divider line between them, as the page lists do", () => {
    const view = draw([itemIn(STARTED, "one"), itemIn(STARTED, "two")]);

    expect(view.findAll("[data-panel-item]")).toHaveLength(2);
    expect(view.find("[data-panel-item] .border-b, [data-panel-item].border-b").exists()).toBe(false);
});
