// @vitest-environment happy-dom
import { effectScope, nextTick, shallowRef, type EffectScope } from "vue";
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import type { AgentStartsData } from "@generated/types/agents";
import { useStartShow } from "./useStartShow";

let scope: EffectScope;

beforeEach(() => {
    vi.useFakeTimers();
    scope = effectScope();
});

afterEach(() => {
    scope.stop();
    vi.useRealTimers();
});

function startsWith(...statuses: string[]): AgentStartsData {
    const steps = statuses.map((status, place) => ({ key: `step-${place}`, status }));

    return {
        title: "",
        description: null,
        starts: [{ id: "s", status: "running", steps }],
    } as unknown as AgentStartsData;
}

function stepsOf(starts: AgentStartsData | null): string[] {
    return starts?.starts[0].steps.map((step) => step.status) ?? [];
}

it("plays a start that ended early to its end, stays, fades, and only then gives the chat back", async () => {
    const given = shallowRef<AgentStartsData | null>(startsWith("done", "running", "waiting"));
    const show = scope.run(() => useStartShow(() => given.value))!;

    expect(show.isShowing.value).toBe(true);

    given.value = null;
    await nextTick();

    expect(show.isShowing.value).toBe(true);
    expect(stepsOf(show.shown.value)).toEqual(["done", "done", "waiting"]);

    vi.advanceTimersByTime(600);
    expect(stepsOf(show.shown.value)).toEqual(["done", "done", "done"]);

    vi.advanceTimersByTime(600 + 2400);
    expect(show.isFading.value).toBe(false);
    expect(show.isShowing.value).toBe(true);

    vi.advanceTimersByTime(100);
    expect(show.isFading.value).toBe(true);

    vi.advanceTimersByTime(600);
    expect(show.isShowing.value).toBe(false);
    expect(show.shown.value).toBeNull();
});

it("leaves a failed start to the chat, which shows what can be done about it", async () => {
    const given = shallowRef<AgentStartsData | null>(startsWith("done", "running"));
    const show = scope.run(() => useStartShow(() => given.value))!;

    given.value = startsWith("done", "failed");
    await nextTick();

    expect(show.isShowing.value).toBe(false);
});
