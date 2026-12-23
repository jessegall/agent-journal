// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import type { IconStatus, PanelItemData } from "@/generated/types/core";

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { shell }, url: "/list" }),
    router: { on: () => () => undefined },
    http: { onRequest: () => () => undefined },
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));

const { default: PanelListItem } = await import("./PanelListItem.vue");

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
        isUnread: false,
        lineType: null,
        section: null,
        contextMenu: null,
        actions: [],
        group: null,
        note: "2 min",
        settings: [],
        number: null,
        mark: { driver: DRIVER, isDashed },
        aside: "Interface builder",
        noteLine: "Sonnet · High",
        version: null,
    };
}

function draw(item: PanelItemData, size: "compact" | "normal" = "normal") {
    return mount(PanelListItem, { props: { item, size, parts: size === "compact" ? [] : ["line"] } });
}

it("leads with the product mark in a ring and says the status, the role, the time and the model in words", () => {
    const view = draw(markedItem("working"));

    expect(view.get("[data-item-mark]").attributes("aria-label")).toBe("Claude Code");
    expect(view.get("[data-panel-item-aside]").text()).toBe("Interface builder");
    expect(view.get("[data-panel-item-note]").text()).toBe("2 min");
    expect(view.get("[data-panel-item-note-line]").text()).toBe("Sonnet · High");
    expect(view.text()).toContain("Working");
    expect(view.text()).toContain("Runs a command");
});

it("puts the role below the name and what happens now below the role", () => {
    const text = draw(markedItem("working")).text();
    const places = ["Runs a command", "Interface builder"].map((words) => text.indexOf(words));

    expect(draw(markedItem("working")).get("[data-panel-item-line]").text()).toBe("Runs a command");
    expect(places[0]).toBeGreaterThan(places[1]!);
});

it("keeps the model of a compact line, which leaves out what happens now", () => {
    const view = draw(markedItem("working"), "compact");

    expect(view.text()).not.toContain("Runs a command");
    expect(view.get("[data-panel-item-note-line]").text()).toBe("Sonnet · High");
});

it.each([
    ["open", true, null],
    ["working", false, null],
    ["waiting", false, "waiting"],
    ["done", false, "done"],
    ["failed", false, "failed"],
    ["failed", true, "failed"],
] as const)(
    "draws the ring of %s, broken: %s, with the corner %s and without any motion",
    (status, isDashed, corner) => {
        const mark = draw(markedItem(status, isDashed)).get("[data-item-mark]");
        const cornerMark = mark.find("[data-icon-corner]");

        expect(mark.get("circle").attributes("stroke-dasharray") !== undefined).toBe(isDashed);
        expect(cornerMark.exists() ? cornerMark.attributes("data-icon-corner") : null).toBe(corner);
        expect(mark.html()).not.toContain("animate");
    },
);
