// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { declaredStyles } from "@shared/testing/driverStyles";
import DriverMark from "@components/icon/DriverMark.vue";

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { drivers: declaredStyles } }),
}));

function drawn(driver: string) {
    const mark = mount(DriverMark, { props: { driver } });

    return {
        label: mark.attributes("aria-label"),
        family: mark.find("[data-driver]").attributes("data-driver"),
    };
}

describe("DriverMark", () => {
    it("shows the label and mark the server declares for each family", () => {
        expect(drawn("claude-code")).toEqual({
            label: "Claude Code",
            family: "claude-code",
        });
        expect(drawn("codex")).toEqual({ label: "Codex", family: "codex" });
    });

    it("keeps the Claude mark in its own colours and draws the Codex mark in the text colour", () => {
        expect(
            mount(DriverMark, { props: { driver: "claude-code" } })
                .find("img")
                .exists(),
        ).toBe(true);
        expect(
            mount(DriverMark, { props: { driver: "codex" } })
                .find("span.bg-current")
                .exists(),
        ).toBe(true);
    });

    it("shows a short, registration or vendor name of a driver with its family's look", () => {
        expect(drawn("claude")).toEqual({
            label: "Claude Code",
            family: "claude-code",
        });
        expect(drawn("codex-headless")).toEqual({
            label: "Codex",
            family: "codex",
        });
        expect(drawn("vendor/claude-code")).toEqual({
            label: "Claude Code",
            family: "claude-code",
        });
    });

    it("keeps the recorded name of a driver no family declares, beside the neutral mark", () => {
        const mark = mount(DriverMark, { props: { driver: "removed-driver" } });

        expect(mark.attributes("aria-label")).toBe("removed-driver");
        expect(mark.find("[data-driver]").exists()).toBe(false);
    });

    it.each([
        ["idle", "Idle", undefined],
        ["working", "Working", undefined],
        ["waiting", "Waiting on you", "waiting"],
        ["failed", "Failed", "failed"],
    ] as const)("shows the %s state with its word as the label and its badge", (state, word, badge) => {
        const mark = mount(DriverMark, {
            props: { driver: "claude-code", size: 12, state },
        });

        expect(mark.attributes("aria-label")).toBe(word);
        expect(mark.attributes("title")).toBe(`Claude Code · ${word}`);
        const shownBadge = mark.find("[data-mark-badge]");

        expect(shownBadge.exists() ? shownBadge.attributes("data-mark-badge") : undefined).toBe(badge);
    });

    it("breathes only while the agent works, and grays the mark otherwise", () => {
        const working = mount(DriverMark, {
            props: { driver: "claude-code", state: "working" },
        });
        const idle = mount(DriverMark, {
            props: { driver: "claude-code", state: "idle" },
        });

        expect(working.find(".mark-breathing").exists()).toBe(true);
        expect(working.find(".grayscale").exists()).toBe(false);
        expect(idle.find(".mark-breathing").exists()).toBe(false);
        expect(idle.find(".grayscale").exists()).toBe(true);
    });
});
