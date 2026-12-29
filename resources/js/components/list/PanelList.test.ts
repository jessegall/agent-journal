// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { nextTick } from "vue";
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import type { ListItemGroupData, PanelItemData } from "@/generated/types/core";
import { PANEL_LIST_PLACE, type PanelListPlace } from "@shared/panelListPlace";
import { panelHosted, panelViewOptions } from "@shared/testing/panelHost";

let url = "/list";
const reload = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { shell }, url }),
    router: { on: () => () => undefined, reload },
    http: { onRequest: () => () => undefined },
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));

vi.mock("@shared/usePageActions", () => ({ useHostedActions: () => ({ choose: vi.fn() }) }));

const { default: PanelList } = await import("./PanelList.vue");

const STARTED: ListItemGroupData = { key: "started", label: "Started", position: 0, isFolded: false };
const COMPLETED: ListItemGroupData = { key: "completed", label: "Completed", position: 1, isFolded: true };

function itemIn(group: ListItemGroupData | null, key: string): PanelItemData {
    return {
        focus: null,
        key,
        label: key,
        line: null,
        href: `/list/${key}`,
        icon: "todos",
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
        image: null,
        contextMenu: null,
        actions: [],
        group,
        note: null,
        settings: [],
        number: null,
        mark: null,
        aside: null,
        noteLine: null,
        version: null,
        hasEnded: group?.isFolded === true,
        noteTime: null,
    };
}

function settingOf(mark: "priority" | "complexity"): PanelItemData["settings"][number] {
    return { title: mark, mark, label: "High", level: 30, menu: { mark: `records.${mark}/one` } };
}

function draw(items: PanelItemData[], olderCounts: Record<string, number> = {}) {
    const name = url.split("/").at(-1) ?? "";
    const place: PanelListPlace = { name, address: url, valueName: (value) => value };

    return mount(PanelList, {
        props: { items, olderCounts },
        attachTo: document.body,
        global: { provide: { [PANEL_LIST_PLACE as symbol]: () => place } },
    });
}

function keysOf(view: ReturnType<typeof draw>): (string | undefined)[] {
    return view.findAll("[data-panel-item]").map((item) => item.attributes("data-panel-item"));
}

beforeEach(() => {
    vi.useFakeTimers({ toFake: ["setTimeout", "clearTimeout", "requestAnimationFrame"] });
    url = `/list/${Math.random()}`;
    reload.mockReset();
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

it("counts the older items of a group and reads them once they are asked for", async () => {
    const view = draw([itemIn(STARTED, "one"), itemIn(COMPLETED, "two")], { completed: 3 });
    const heads = view.findAll("[data-list-group]");

    expect(heads.map((head) => head.get("[data-list-group-count]").text())).toEqual(["1", "4"]);
    expect(view.find("[data-panel-list-older]").exists()).toBe(false);

    await heads[1].trigger("click");
    expect(reload).not.toHaveBeenCalled();

    await view.get("[data-panel-list-older]").trigger("click");
    expect(reload).toHaveBeenCalledExactlyOnceWith({ only: ["items"], preserveErrors: true });

    const items = ["two", "three", "four", "five"].map((key) => itemIn(COMPLETED, key));
    await view.setProps({ items: [itemIn(STARTED, "one"), ...items], olderCounts: {} });

    expect(keysOf(view)).toEqual(["one", "two", "three", "four", "five"]);
    expect(view.find("[data-panel-list-older]").exists()).toBe(false);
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
    const view = mount(panelHosted(PanelList), { props: { items: [item], olderCounts: {} }, attachTo: document.body });
    await nextTick();

    expect(view.text()).not.toContain("Two minutes ago");
    expect(panelViewOptions().map((option) => option.label)).toEqual(["Size · All lists", "Subtitle"]);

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

it("starts a compact list of items with a mark with what happens now, until the user hides it", async () => {
    localStorage.setItem("panel-list-size", "compact");
    const driver = { label: "Claude Code", markUrl: "/claude.svg", hasBrandColours: true };
    const item = { ...itemIn(STARTED, "one"), line: "Runs a command", mark: { driver, isDashed: false } };
    const view = mount(panelHosted(PanelList), { props: { items: [item], olderCounts: {} }, attachTo: document.body });
    await nextTick();

    expect(view.text()).toContain("Runs a command");

    panelViewOptions()[1].choose("off");
    await nextTick();
    expect(view.text()).not.toContain("Runs a command");
});

it("offers the priority and the complexity only where an item has them, and hides what is switched off", async () => {
    const item = { ...itemIn(STARTED, "one"), note: "7", settings: [settingOf("complexity"), settingOf("priority")] };
    const view = mount(panelHosted(PanelList), { props: { items: [item], olderCounts: {} }, attachTo: document.body });
    await nextTick();

    expect(panelViewOptions().map((option) => option.label)).toEqual(["Size · All lists", "Priority", "Complexity"]);
    expect(view.findAll("[data-setting-menu]")).toHaveLength(2);

    panelViewOptions()[1].choose("off");
    panelViewOptions()[2].choose("off");
    await nextTick();
    expect(view.find("[data-setting-menu]").exists()).toBe(false);
});

it("keeps a title on one line, with the whole title under the pointer", () => {
    const view = mount(panelHosted(PanelList), {
        props: { items: [itemIn(STARTED, "one")], olderCounts: {} },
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
