// @vitest-environment happy-dom
import { enableAutoUnmount, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import { nextTick } from "vue";
import type { AgentOptionData } from "@generated/types/chat";
import type { SessionActivityStatus } from "@shared/CoreTypes";
import { notifyRunningCommand, type RunningCommandData } from "@shared/runningCommands";
import { RUNNING_COMMAND_GAP_MS } from "../../../composables/useRunningCommand";
import RunningCommand from "./RunningCommand.vue";

function agentIn(sessionStatus: SessionActivityStatus, reason: string | null = null): AgentOptionData {
    const labels: Partial<Record<SessionActivityStatus, string>> = {
        working: "Working",
        starting: "Starting the session",
        "waiting-for-sign-in": "Waiting for sign-in",
    };

    return {
        id: "agent-1",
        waitsOnYou: false,
        needsAttention: false,
        status: { sessionStatus, reason, label: labels[sessionStatus] ?? "Stopped" },
    } as unknown as AgentOptionData;
}

function running(line: string | null, changedAt = new Date().toISOString()): RunningCommandData {
    return { agentId: "agent-1", line, isRunning: line !== null, changedAt };
}

function mountStrip(
    sessionStatus: SessionActivityStatus = "working",
    seed: RunningCommandData | undefined = undefined,
    reason: string | null = null,
) {
    return mount(RunningCommand, {
        props: { agent: agentIn(sessionStatus, reason), inboxId: "chat-1", seed },
    });
}

enableAutoUnmount(afterEach);

describe("RunningCommand", () => {
    it("names the seeded command with its full text as the title beside the working dot", () => {
        const strip = mountStrip("working", running("Bash npm test"));

        const line = strip.get("[data-running-line]");
        expect([line.text(), line.attributes("title")]).toEqual(["Bash npm test", "Bash npm test"]);
        expect(line.classes()).toContain("truncate");
        expect(strip.get("[data-running-dot]").attributes("data-dot-state")).toBe("working");
    });

    it.each([
        ["working", "Working", "working"],
        ["starting", "Starting the session", "working"],
        ["idle", "Idle", "idle"],
        ["stopped", "Idle", "idle"],
        ["waiting-for-sign-in", "Waiting for sign-in", "waiting"],
    ] as const)(
        "shows a %s agent with no command in its session's words beside its dot",
        (sessionStatus, word, state) => {
            const strip = mountStrip(sessionStatus);

            expect(strip.get("[data-running-idle]").text()).toBe(word);
            expect(strip.find("[data-running-line]").exists()).toBe(false);
            expect(strip.get("[data-running-dot]").attributes("data-dot-state")).toBe(state);
        },
    );

    it("names a failed agent's reason beside the failed dot", () => {
        const strip = mountStrip("failed", undefined, "The host was unlinked from this journal.");

        expect(strip.get("[data-running-idle]").text()).toBe("The host was unlinked from this journal.");
        expect(strip.get("[data-running-dot]").attributes("data-dot-state")).toBe("failed");
    });

    it("rolls in a new text and keeps the same element for the same text again", async () => {
        vi.useFakeTimers();
        const strip = mountStrip();
        notifyRunningCommand(running("Bash npm test", "2026-11-28T10:00:00.000000Z"));
        await nextTick();
        const first = strip.get("[data-running-line]").element;

        vi.advanceTimersByTime(RUNNING_COMMAND_GAP_MS);
        notifyRunningCommand(running("Bash npm test", "2026-11-28T10:00:01.000000Z"));
        await nextTick();
        expect(strip.get("[data-running-line]").element).toBe(first);

        vi.advanceTimersByTime(RUNNING_COMMAND_GAP_MS);
        notifyRunningCommand(running("Bash npm run build", "2026-11-28T10:00:02.000000Z"));
        await nextTick();
        expect(strip.get("[data-running-line]").element).not.toBe(first);
        expect(strip.get("[data-running-line]").text()).toBe("Bash npm run build");
        vi.useRealTimers();
    });
});
