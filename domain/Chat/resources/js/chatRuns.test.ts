import { describe, expect, it } from "vitest";
import type { AgentLogLineData } from "@generated/types/chat";
import { chatRuns, turnLog } from "./chatRuns";

function line(type: AgentLogLineData["type"], reason: string | null = null): AgentLogLineData {
    return {
        id: type,
        at: "2026-12-01T06:50:59Z",
        type,
        title: type,
        detail: reason ?? "",
        isFailure: reason !== null,
        reason,
        evidence: null,
        retryAt: null,
    };
}

describe("the chat's runs", () => {
    it("shows a start the host refused as failed, with the host's reason", () => {
        const refusal = "The helper container was refused.";

        const runs = chatRuns([line("start-asked"), line("start-refused", refusal)], "idle");

        expect(runs[0]?.state).toBe("failed");
        expect(runs[0]?.label).toContain(refusal);
    });

    it("shows a start that went through as started", () => {
        const runs = chatRuns([line("start-asked")], "idle");

        expect([runs[0]?.state, runs[0]?.label]).toEqual(["done", "Started the agent"]);
    });

    it("names the refused start, not the turn it kept from opening, as the turn's failure", () => {
        const refusal = "The helper container was refused.";
        const runs = chatRuns([line("turn-failed", "The turn did not go through."), line("start-refused", refusal)], "idle");

        expect(turnLog(runs, false).label).toContain(refusal);
    });
});
