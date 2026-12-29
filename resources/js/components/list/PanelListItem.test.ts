// @vitest-environment happy-dom
import { enableAutoUnmount, mount } from "@vue/test-utils";
import { afterEach, expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";
import { shell } from "@shared/testing/shellTesting";
import type { IconStatus, PanelItemData } from "@/generated/types/core";
import type { PanelListSize } from "@shared/usePanelListView";

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { shell }, url: "/list" }),
    router: { on: () => () => undefined },
    http: { onRequest: () => () => undefined },
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));

const { default: PanelListItem } = await import("./PanelListItem.vue");
const { provideMenuHost } = await import("@shared/useContextMenu");

enableAutoUnmount(afterEach);

const DRIVER = { label: "Claude Code", markUrl: "/claude.svg", hasBrandColours: true };

function markedItem(iconStatus: IconStatus, isDashed = false): PanelItemData {
    return {
        key: "one",
        label: "Wren",
        line: "Runs a command",
        href: "/list/one",
        icon: "agents",
        iconStatus,
        iconStatusLabel: "Working",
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
        group: null,
        note: "2 min",
        settings: [],
        number: null,
        mark: { driver: DRIVER, isDashed },
        aside: "Interface builder",
        noteLine: "Local · Native · Sonnet · High",
        version: null,
        hasEnded: false,
        noteTime: null,
        focus: null,
    };
}

/** The item under a menu host, which the dots of its menu need. */
function draw(item: PanelItemData, size: PanelListSize = "normal") {
    const Shell = defineComponent({
        props: ["item", "size"],
        setup: (props) => {
            provideMenuHost();

            return () => h(PanelListItem, { item: props.item, size: props.size, parts: ["line"] });
        },
    });

    return mount(Shell, { props: { item, size } });
}

function wordsOf(view: ReturnType<typeof draw>, part: string): string {
    return view.get(`[data-panel-item-${part}]`).text();
}

it("leads with the product mark in a ring and says the status in words", () => {
    const view = draw(markedItem("working"));

    expect(view.get("[data-item-mark]").attributes("aria-label")).toBe("Claude Code");
    expect(view.text()).toContain("Working");
});

it.each(["normal", "large"] as const)("stands on three lines in %s, with the time and the step at the end", (size) => {
    const view = draw(markedItem("working"), size);
    const lines = [...view.get("[data-panel-item-note-line]").element.parentElement!.parentElement!.children];

    expect(lines).toHaveLength(3);
    expect(lines[0].firstElementChild!.textContent.trim()).toBe("Wren");
    expect(lines[0].lastElementChild!.textContent.trim()).toBe("2 min");
    expect(lines[1].firstElementChild!.textContent.trim()).toBe("Interface builder");
    expect(lines[1].lastElementChild!.textContent.trim()).toBe("Runs a command");
    expect(lines[2].textContent.trim()).toBe("Local · Native · Sonnet · High");
});

it("stands on two lines for an item without a role, with the step below the time", () => {
    const view = draw({ ...markedItem("working"), aside: null });
    const line = view.get("[data-panel-item-note-line]").element.parentElement!;

    expect(view.find("[data-panel-item-aside]").exists()).toBe(false);
    expect(line.lastElementChild!.textContent).toBe("Runs a command");
    expect(view.html()).toContain("h-13.5");
});

it("stands on one line in compact, without what the agent runs on", () => {
    const view = draw(markedItem("working"), "compact");
    const words = [...view.get("[data-panel-item-aside]").element.parentElement!.children].map((word) =>
        word.textContent.trim(),
    );

    expect(words).toEqual(["Wren", "Working", "Interface builder", "Runs a command", "2 min"]);
});

it.each(["compact", "normal", "large"] as const)("lets only the time make way for the menu in %s", (size) => {
    const view = draw({ ...markedItem("working"), contextMenu: { mark: "agents.started_agent/one" } }, size);
    const makesWay = (part: string) =>
        view.get(`[data-panel-item-${part}]`).classes().includes("group-hover/item:opacity-0");

    expect(makesWay("note")).toBe(true);
    expect(makesWay("line")).toBe(false);
    expect(makesWay("aside")).toBe(false);
});

it.each(["compact", "normal", "large"] as const)("has no tooltip of the browser over its words in %s", (size) => {
    expect(draw(markedItem("working"), size).find("[title]").exists()).toBe(false);
});

it("puts a new step in the place of the old one", async () => {
    const item = markedItem("working");
    const view = draw(item);
    const step = view.get("[data-panel-item-line]").element;

    await view.setProps({ item: { ...item, line: "Thinking" } });

    expect(view.get("[data-panel-item-line]").element).toBe(step);
    expect(step.textContent).toBe("Thinking");
});

it("leaves out the step when the user hides it", () => {
    const view = mount(PanelListItem, { props: { item: markedItem("working"), size: "normal", parts: [] } });

    expect(view.find("[data-panel-item-line]").exists()).toBe(false);
    expect(wordsOf(view, "note-line")).toBe("Local · Native · Sonnet · High");
});

const STATES = [
    ["open", true, null],
    ["working", false, null],
    ["waiting", false, "waiting"],
    ["resting", false, "resting"],
    ["done", false, "done"],
    ["failed", false, "failed"],
    ["failed", true, "failed"],
] as const;

const SIZES = ["compact", "normal", "large"] as const;

it.each(SIZES.flatMap((size) => STATES.map((state) => [size, ...state] as const)))(
    "draws in %s the ring of %s, broken: %s, with the corner %s and without any motion",
    (size, status, isDashed, corner) => {
        const view = draw(markedItem(status, isDashed), size);
        const mark = view.get("[data-item-mark]");
        const cornerMark = mark.find("[data-icon-corner]");

        expect(mark.get("circle").attributes("stroke-dasharray") !== undefined).toBe(isDashed);
        expect(cornerMark.exists() ? cornerMark.attributes("data-icon-corner") : null).toBe(corner);
        expect(mark.html()).not.toContain("animate");
    },
);

it("leaves an item without a mark with its line below its title and its note at the end", () => {
    const view = draw({ ...markedItem("working"), mark: null, aside: null, noteLine: null });

    expect(view.find("[data-panel-item-line]").exists()).toBe(false);
    expect(view.get("[title]").attributes("title")).toBe("Wren");
    expect(view.text()).toContain("Runs a command");
    expect(wordsOf(view, "note")).toBe("2 min");
});

it.each(SIZES)("is quiet in %s only once its record is over, whatever its fold, its icon and its words are", (size) => {
    const lookOf = (item: PanelItemData): string[] =>
        [...draw(item, size).get("a").element.querySelectorAll("*")]
            .filter((word) => word.children.length === 0 && word.textContent.trim() === item.label)
            .map((word) => word.className);

    const item = markedItem("working");
    const usual = lookOf(item);
    const folded = { key: "finished", label: "Finished", position: 1, isFolded: true };
    const open = { ...folded, isFolded: false };

    expect(lookOf({ ...item, group: folded, iconStatus: "done", iconStatusLabel: "Finished" })).toEqual(usual);
    expect(lookOf({ ...item, group: open, hasEnded: true })).not.toEqual(usual);
});

it("counts on with how long ago its moment was while the page is open", async () => {
    vi.useFakeTimers({ now: new Date("2026-12-28T18:03:00Z") });

    const view = draw({ ...markedItem("done"), note: null, noteTime: "2026-12-28T18:03:00Z" });
    const note = () => view.get("[data-panel-item-note]").text();
    const atFirst = note();

    await vi.advanceTimersByTimeAsync(120_000);

    expect(note()).not.toBe(atFirst);
    expect(note()).toContain("2");
    vi.useRealTimers();
});
