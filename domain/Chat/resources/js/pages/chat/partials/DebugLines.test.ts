// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import type { AgentLogLineData } from "@generated/types/chat";
import DebugLines from "./DebugLines.vue";

const KINDS: Array<[AgentLogLineData["type"], string, boolean]> = [
  ["start-asked", "Start asked", false],
  ["start-refused", "Start refused", true],
  ["start-ended", "Ended", false],
  ["process-started", "Process started", false],
  ["process-ended", "Process ended", false],
  ["process-failed", "Process failed", true],
  ["turn-requested", "Turn requested", false],
  ["turn-request-failed", "Turn request failed", true],
  ["turn-opened", "Turn opened", false],
  ["turn-failed", "Turn failed", true],
  ["retrying", "Retrying", false],
  ["abandoned", "Abandoned", true],
];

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

async function unfolded(lines: AgentLogLineData[]) {
  const shown = mount(DebugLines, { props: { lines } });
  await shown.get("[data-debug-toggle]").trigger("click");

  return shown;
}

describe("DebugLines", () => {
  afterEach(() => {
    vi.useRealTimers();
  });

  it("keeps the lines folded into one small icon until it is pressed, red when a step failed", async () => {
    const lines = mount(DebugLines, {
      props: { lines: [lineOf("turn-requested", "Turn requested", false), lineOf("turn-request-failed", "Turn request failed", true)] },
    });

    expect(lines.find("[data-debug-line]").exists()).toBe(false);
    expect(lines.get("[data-debug-toggle]").classes()).toContain("text-danger");
    await lines.get("[data-debug-toggle]").trigger("click");

    expect(lines.findAll("[data-debug-line]")).toHaveLength(2);
  });

  it.each(KINDS)("shows a %s line quietly with its words and detail, a failure in red", async (type, title, isFailure) => {
    const lines = mount(DebugLines, { props: { lines: [lineOf(type, title, isFailure)] } });
    await lines.get("[data-debug-toggle]").trigger("click");
    const line = lines.get(`[data-debug-line="${type}"]`);

    expect(line.text()).toContain(title);
    expect(line.classes()).toContain(isFailure ? "text-danger" : "text-text-4");
  });

  it("opens Technical details at the line pressed, and shows nothing with no line", async () => {
    const lines = mount(DebugLines, { props: { lines: [lineOf("turn-request-failed", "Turn request failed", true)] } });
    await lines.get("[data-debug-toggle]").trigger("click");

    await lines.get("[data-debug-line]").trigger("click");

    expect(lines.emitted("open")).toEqual([["line-turn-request-failed"]]);
    expect(mount(DebugLines, { props: { lines: [] } }).find("[data-debug-lines]").exists()).toBe(false);
  });

  it("shows a waiting retry quietly, counting down to its time, and keeps the icon quiet", async () => {
    vi.useFakeTimers();
    vi.setSystemTime(new Date("2026-11-28T14:31:00+00:00"));
    const waiting = retryLine("waiting", "Turn open failed · retry 1 of 3", "2026-11-28T14:31:05+00:00");
    const lines = await unfolded([waiting]);

    expect(lines.get("[data-debug-countdown]").text()).toBe("· Turn open failed · retry 1 of 3 in 5 s");
    await vi.advanceTimersByTimeAsync(2000);

    expect(lines.get("[data-debug-countdown]").text()).toBe("· Turn open failed · retry 1 of 3 in 3 s");
    expect(lines.get("[data-debug-toggle]").classes()).toContain("text-text-4");
    expect(lines.get('[data-debug-line="retrying"]').classes()).not.toContain("text-danger");
  });

  it("shows a retry that went through as its own step, quietly", async () => {
    const lines = await unfolded([
      { ...lineOf("turn-opened", "Turn opened", false), detail: "Turn opened on retry 2 of 3" },
    ]);

    expect(lines.get('[data-debug-line="turn-opened"]').text()).toContain("Turn opened on retry 2 of 3");
    expect(lines.find("[data-debug-countdown]").exists()).toBe(false);
    expect(lines.get("[data-debug-toggle]").classes()).toContain("text-text-4");
  });

  it("shows a series that gave up in red, and the icon red", async () => {
    const lines = await unfolded([lineOf("abandoned", "Abandoned", true)]);

    expect(lines.get('[data-debug-line="abandoned"]').classes()).toContain("text-danger");
    expect(lines.get("[data-debug-toggle]").classes()).toContain("text-danger");
  });

  it("shows a refused or cancelled retry as such, never in red", async () => {
    const lines = await unfolded([
      retryLine("refused", "Turn request · retry 1 of 3 · refused", null),
      retryLine("cancelled", "Turn request · retry 2 of 3 · cancelled", null),
    ]);

    const shown = lines.findAll('[data-debug-line="retrying"]');
    expect(shown.map((line) => line.classes().includes("text-danger"))).toEqual([false, false]);
    expect(shown[1].text()).toContain("cancelled");
    expect(lines.get("[data-debug-toggle]").classes()).toContain("text-text-4");
  });
});
