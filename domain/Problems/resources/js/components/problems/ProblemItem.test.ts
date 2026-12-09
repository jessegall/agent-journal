// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";

vi.mock("@inertiajs/vue3", () => ({ Link: { template: "<a><slot /></a>" } }));

const { default: ProblemItem } = await import("./ProblemItem.vue");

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
        unavailableReason: null,
        closedAt: null,
        closedReason: null,
        recipient: null,
        handoffUrl: null,
        hasHelp: true,
        isRecipientRead: false,
        repairResult: null,
        ...extra,
    };

    return mount(ProblemItem, {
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
    it("says where the problem was sent, then that the agent is looking at it", () => {
        expect(row({ recipient: "Agent 1", handoffUrl: "/?chat" }).text()).toContain("Sent to Agent 1");
        expect(
            row({
                recipient: "Agent 1",
                handoffUrl: "/?chat",
                isRecipientRead: true,
            }).text(),
        ).toContain("Agent 1 is looking at it");
    });

    it("wraps a long command without widening the console", () => {
        expect(row({ command: "docker compose logs scheduler --tail 50" }).find("pre").classes()).toContain(
            "break-all",
        );
    });

    it("copies the whole error as plain text, whatever its section", async () => {
        const writeText = vi.fn(async (_text: string) => undefined);
        vi.stubGlobal("navigator", { clipboard: { writeText } });

        for (const section of ["open", "ignored"]) {
            await row({ command: "journal host upgrade build-2" }, section).find("[data-copy-error]").trigger("click");
        }

        const copied = writeText.mock.calls.map(([text]) => text.split("\n"));
        const expected = [
            "The host build-2 runs release 6.1.4",
            "Host build-2",
            expect.stringMatching(/^Since /),
            "It runs 6.1.4.",
            "journal host upgrade build-2",
        ];
        expect(copied).toEqual([expected, expected]);
        vi.unstubAllGlobals();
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
