// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import type { AgentLogLineData } from "@generated/types/chat";
import AgentLogLines from "./AgentLogLines.vue";

const failedTurn: AgentLogLineData = {
    id: "01jturnfailed00000000000000",
    at: "2026-12-09T14:31:05+00:00",
    type: "turn-failed",
    title: "Turn failed",
    detail: "The provider refused to open the session",
    isFailure: true,
    reason: "No conversation found with session ID 7ea6dd95.",
    evidence: null,
    retryAt: null,
};

describe("AgentLogLines", () => {
    it("draws a failed turn's failure and its reason in red", () => {
        const lines = mount(AgentLogLines, { props: { lines: [failedTurn], failed: true } });
        const line = lines.get('[data-debug-line="turn-failed"]');

        expect(line.text()).toContain(failedTurn.detail);
        expect(lines.get("[data-debug-reason]").text()).toBe(`· ${failedTurn.reason}`);
        expect(line.classes()).toContain("text-danger");
    });

    it("draws no reason for a line without one", () => {
        const plain = { ...failedTurn, type: "turn-opened", isFailure: false, reason: null } as AgentLogLineData;
        const lines = mount(AgentLogLines, { props: { lines: [plain], failed: false } });

        expect(lines.find("[data-debug-reason]").exists()).toBe(false);
    });
});
