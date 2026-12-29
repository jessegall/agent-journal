// @vitest-environment happy-dom
import { effectScope, nextTick, shallowRef, type EffectScope } from "vue";
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import type { AgentStartsData } from "@generated/types/chat";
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

function abandonedWith(...statuses: string[]): AgentStartsData {
    const { starts, ...rest } = startsWith(...statuses);

    return { ...rest, starts: starts.map((start) => ({ ...start, status: "abandoned" })) };
}

function stepsOf(starts: AgentStartsData | null): string[] {
    return starts?.starts[0].steps.map((step) => step.status) ?? [];
}

it("plays a start that ended early to its end, stays, fades, and only then gives the chat back", async () => {
    const given = shallowRef<AgentStartsData | null>(startsWith("done", "running", "waiting"));
    const show = scope.run(() =>
        useStartShow(
            () => given.value,
            () => "chat",
        ),
    )!;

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
    const show = scope.run(() =>
        useStartShow(
            () => given.value,
            () => "chat",
        ),
    )!;

    given.value = startsWith("done", "failed");
    await nextTick();

    expect(show.isShowing.value).toBe(false);
});

it("leaves a start that ended without an answer to the chat at once, drawing no step as done", async () => {
    const given = shallowRef<AgentStartsData | null>(startsWith("done", "running", "waiting"));
    const show = scope.run(() =>
        useStartShow(
            () => given.value,
            () => "chat",
        ),
    )!;

    given.value = abandonedWith("done", "running", "waiting");
    await nextTick();

    expect(show.isShowing.value).toBe(false);

    vi.advanceTimersByTime(600 * 3 + 2500 + 600);

    expect(show.shown.value).toBeNull();
    expect(show.isShowing.value).toBe(false);
});

it("stands alone from the first frame and gives the chat back while it fades", async () => {
    const given = shallowRef<AgentStartsData | null>(startsWith("done", "done"));
    const show = scope.run(() =>
        useStartShow(
            () => given.value,
            () => "chat",
        ),
    )!;

    expect(show.isAlone.value).toBe(true);

    given.value = null;
    await nextTick();
    vi.advanceTimersByTime(2500);

    expect(show.isFading.value).toBe(true);
    expect(show.isAlone.value).toBe(false);
    expect(show.isShowing.value).toBe(true);
});

it("plays once per chat, and again for another chat", async () => {
    const given = shallowRef<AgentStartsData | null>(startsWith("done", "done"));
    const chatKey = shallowRef("first");
    const show = scope.run(() =>
        useStartShow(
            () => given.value,
            () => chatKey.value,
        ),
    )!;

    given.value = null;
    await nextTick();
    vi.advanceTimersByTime(2500 + 600);

    given.value = startsWith("done", "done");
    await nextTick();

    expect(show.isShowing.value).toBe(false);

    chatKey.value = "second";
    await nextTick();

    expect(show.isAlone.value).toBe(true);
});

it("calls the agent ready only once the last step is drawn as done", async () => {
    const given = shallowRef<AgentStartsData | null>({
        ...startsWith("done", "running"),
        title: "Ada is getting ready",
        readyTitle: "Ada is ready",
    });
    const show = scope.run(() =>
        useStartShow(
            () => given.value,
            () => "chat",
        ),
    )!;

    given.value = null;
    await nextTick();

    expect(show.shown.value?.title).toBe("Ada is getting ready");

    vi.advanceTimersByTime(600);

    expect(show.shown.value?.title).toBe("Ada is ready");
});
