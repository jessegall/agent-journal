// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";

vi.mock("@inertiajs/vue3", () => ({ Link: { template: "<a><slot /></a>" } }));

const { default: ProblemRow } = await import("./ProblemRow.vue");

function row(extra: Record<string, unknown> = {}, section = "open") {
    const problem = {
        id: "p1",
        version: 2,
        severity: "warning",
        status: "open",
        source: "Host build-2",
        since: "2026-11-28T15:02:00Z",
        title: "The host build-2 runs release 6.1.4",
        reason: "It runs 6.1.4.",
        advice: "Fix asks it to upgrade.",
        command: null,
        remedy: "Upgrade the host to release 6.2.0",
        unavailableReason: null,
        repairFailure: null,
        closedAt: null,
        closedReason: null,
        recipient: null,
        conversationUrl: null,
        hostsUrl: null,
        hasHelp: true,
        isRecipientRead: false,
        repairAction: null,
        repairTrigger: null,
        repairResult: null,
        ...extra,
    };

    return mount(ProblemRow, {
        attachTo: document.body,
        props: {
            problem: problem as never,
            section: section as never,
            busy: false,
        },
    });
}

afterEach(() => {
    document.body.innerHTML = "";
});

describe("a problem row", () => {
    it("offers Fix and Auto-fix only with a remedy", () => {
        expect(row().text()).toContain("Fix");
        expect(row({ remedy: null }).find("[data-auto-fix]").exists()).toBe(false);
    });

    it("confirms Auto-fix in place, and Escape cancels it back to Auto-fix", async () => {
        const view = row();
        await view.find("[data-auto-fix]").trigger("click");
        expect(view.find('[role="group"]').exists()).toBe(true);

        await view.find('[role="group"]').trigger("keydown", { key: "Escape" });

        expect(view.find('[role="group"]').exists()).toBe(false);
        expect(view.emitted("act")).toBeUndefined();
    });

    it("sends the rule on confirmation", async () => {
        const view = row();
        await view.find("[data-auto-fix]").trigger("click");
        await view.find("[data-auto-fix-confirm]").trigger("click");

        expect(view.emitted("act")?.[0]).toEqual(["auto-fix"]);
    });

    it("shows Fixing while a repair waits", () => {
        expect(row({ status: "fixing" }).text()).toContain("Fixing…");
    });

    it("says where the problem was sent, then that the agent is looking at it", () => {
        expect(row({ recipient: "Agent 1", conversationUrl: "/?chat" }).text()).toContain("Sent to Agent 1");
        expect(
            row({
                recipient: "Agent 1",
                conversationUrl: "/?chat",
                isRecipientRead: true,
            }).text(),
        ).toContain("Agent 1 is looking at it");
    });

    it("wraps a long command without widening the console", () => {
        expect(row({ command: "docker compose logs scheduler --tail 50" }).find("pre").classes()).toContain(
            "break-all",
        );
    });

    it("offers Show again for a hidden problem", async () => {
        const view = row({}, "ignored");
        await view
            .findAll("button")
            .find((button) => button.text() === "Show again")
            ?.trigger("click");

        expect(view.emitted("act")?.[0]).toEqual(["show"]);
    });
});
