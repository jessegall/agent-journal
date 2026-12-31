// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import type { AutomationListItemData } from "@generated/types/automation";
import { clockTime } from "@shared/format";
import { listRow } from "@shared/testing/made";
import AutomationItem from "./AutomationItem.vue";

const TODAY = new Date(2026, 11, 24, 12, 0);
const NIGHT = new Date(2026, 11, 24, 3, 0).toISOString();

const ITEM: AutomationListItemData = {
    ...listRow({ key: "a1", label: "Nightly backup", icon: "clock", href: "/automations/a1", section: "c1" }),
    when: "Every day 03:00",
    what: "Send a message",
    at: null,
    isPaused: false,
};

function draw(values: Partial<AutomationListItemData> = {}) {
    return mount(AutomationItem, { props: { item: { ...ITEM, ...values }, selected: false } });
}

beforeEach(() => vi.useFakeTimers({ now: TODAY }));
afterEach(() => vi.useRealTimers());

it("shows the name, what it waits for and what it does then", () => {
    const text = draw().text();

    expect(text).toContain("Nightly backup");
    expect(text).toMatch(/Every day 03:00\s*Send a message/);
});

it("shows nothing at the end for one that waits for words", () => {
    expect(draw().find("[data-automation-standing]").exists()).toBe(false);
});

it("shows a failure with its time", () => {
    const standing = draw({ iconStatus: "failed", iconStatusLabel: "Failed", at: NIGHT }).get(
        "[data-automation-standing]",
    );

    expect(standing.text().replace(/\s+/g, " ")).toBe(`Failed ${clockTime(NIGHT)}`);
});

it("shows that somebody has to do something", () => {
    const standing = draw({ iconStatus: "waiting", iconStatusLabel: "Needs you" }).get("[data-automation-standing]");

    expect(standing.text()).toBe("Needs you");
});
