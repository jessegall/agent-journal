// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import type { AgentLogLineData } from "@generated/types/chat";
import { chatRuns, turnLog, type ChatRun } from "../../../chatRuns";
import DebugLines from "./DebugLines.vue";

function lineOf(type: AgentLogLineData["type"], title: string, isFailure: boolean): AgentLogLineData {
    return {
        id: `line-${type}`,
        at: "2026-11-28T14:31:05+00:00",
        type,
        title,
        detail: isFailure ? "Claude Code refused the sign-in" : "Agent terminal · 0.9 s",
        isFailure,
        reason: isFailure ? "Claude Code refused the sign-in" : null,
        evidence: isFailure ? "exit code 1" : null,
        retryAt: null,
    };
}

function retryLine(id: string, detail: string, retryAt: string | null): AgentLogLineData {
    return { ...lineOf("retrying", "Retrying", false), id, detail, retryAt };
}

function shown(run: ChatRun) {
    return mount(DebugLines, { props: { run } });
}

describe("DebugLines", () => {
    afterEach(() => vi.useRealTimers());

    it("unfolds a recovered start in place without coloring the retry red", async () => {
        const [run] = chatRuns(
            [
                lineOf("start-asked", "Start asked", false),
                lineOf("process-failed", "Process failed", true),
                lineOf("process-started", "Process started", false),
            ],
            "idle",
        );
        const lines = shown(run);

        expect(lines.get("[data-debug-toggle]").text()).toBe("Started the agent");
        expect(lines.find("[data-debug-line]").exists()).toBe(false);
        await lines.get("[data-debug-toggle]").trigger("click");
        expect(lines.findAll("[data-debug-line]")).toHaveLength(3);
        expect(lines.get('[data-debug-line="process-failed"]').classes()).toContain("text-text-4");

        await lines.get('[data-debug-line="process-failed"]').trigger("click");
        expect(lines.emitted("open")).toEqual([["line-process-failed"]]);
        await lines.get("[data-debug-toggle]").trigger("click");
        expect(lines.find("[data-debug-line]").exists()).toBe(false);
    });

    it("animates a waiting start and counts down to its retry", async () => {
        vi.useFakeTimers();
        vi.setSystemTime(new Date("2026-11-28T14:31:00+00:00"));
        const [run] = chatRuns(
            [
                lineOf("start-asked", "Start asked", false),
                retryLine("waiting", "Open failed · retry 1 of 3", "2026-11-28T14:31:05+00:00"),
            ],
            "starting",
        );
        const lines = shown(run);

        expect(lines.get("[data-debug-toggle]").text()).toBe("Starting the agent");
        expect(lines.find(".chat-working-label").exists()).toBe(true);
        expect(lines.findAll(".chat-working-dots i")).toHaveLength(3);
        await lines.get("[data-debug-toggle]").trigger("click");
        expect(lines.get("[data-debug-countdown]").text()).toBe("· Open failed · retry 1 of 3 in 5 s");
        await vi.advanceTimersByTimeAsync(2000);
        expect(lines.get("[data-debug-countdown]").text()).toBe("· Open failed · retry 1 of 3 in 3 s");
        lines.unmount();
    });

    it("colors a final start failure and offers a separate disclosure for each completed turn", async () => {
        const [failed] = chatRuns([lineOf("start-refused", "Start refused", true)], "refused");
        const lines = shown(failed);
        expect(lines.get("[data-debug-toggle]").text()).toMatch(/^The agent did not start: /);
        expect(lines.get("[data-debug-toggle]").classes()).toContain("text-danger");
        expect(lines.find(".chat-working-dots").exists()).toBe(false);
        await lines.get("[data-debug-toggle]").trigger("click");
        expect(lines.get("[data-debug-line]").classes()).toContain("text-danger");

        const turns = chatRuns(
            [
                lineOf("turn-requested", "Turn requested", false),
                lineOf("turn-opened", "Turn opened", false),
                { ...lineOf("turn-requested", "Turn requested", false), id: "second-request" },
                { ...lineOf("turn-opened", "Turn opened", false), id: "second-open" },
            ],
            "idle",
        );
        expect(turns.map((turn) => turn.label)).toEqual(["Opened a turn", "Opened a turn"]);
    });

    it("folds a turn's runs into one log that stops working once the reply has arrived", () => {
        const runs = chatRuns(
            [lineOf("start-asked", "Start asked", false), lineOf("turn-requested", "Turn requested", false)],
            "working",
        );

        const waiting = turnLog(runs, false);
        const replied = turnLog(runs, true);

        expect([waiting.state, waiting.label, waiting.lines.length]).toEqual(["active", "Opening a turn", 2]);
        expect([replied.state, replied.label]).toEqual(["done", "Worked on your message · 2 steps"]);
        expect(shown(replied).find("[data-debug-toggle]").text()).toContain("Worked on your message · 2 steps");
    });

    it("names a start that ends in the agent's hello as the start", () => {
        const runs = chatRuns(
            [lineOf("start-asked", "Start asked", false), lineOf("process-started", "Agent terminal started", false)],
            "idle",
        );

        expect(turnLog(runs, true).label).toBe("Started the agent · 2 steps");
    });

    it("stops a requested turn's dots once the session is idle again", () => {
        const runs = chatRuns([lineOf("turn-requested", "Turn requested", false)], "idle");

        expect(turnLog(runs, false).state).toBe("done");
    });
});
