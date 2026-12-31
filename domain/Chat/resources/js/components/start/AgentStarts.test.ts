// @vitest-environment happy-dom
import { mount, shallowMount } from "@vue/test-utils";
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import type { AgentStartData, AgentStartsData } from "@generated/types/chat";
import StartFailure from "./StartFailure.vue";
import StartList from "./StartList.vue";
import StartSteps from "./StartSteps.vue";
import AgentStarts from "./AgentStarts.vue";

beforeEach(() => vi.useFakeTimers());
afterEach(() => vi.useRealTimers());

function start(id: string, given: Partial<AgentStartData> = {}): AgentStartData {
    const mark = { label: "Claude", markUrl: "/claude.svg", hasBrandColours: true };

    return {
        id,
        name: id,
        mark,
        status: "running",
        secondsRunning: 0,
        line: "Making its container",
        steps: [],
        failure: null,
        wait: null,
        ...given,
    };
}

function startsOf(...starts: AgentStartData[]): AgentStartsData {
    return { title: "Getting ready", readyTitle: null, description: "Only the first time", place: null, starts };
}

function areDetailsHidden(view: ReturnType<typeof shallowMount>): boolean {
    return view.get("[data-start-details]").classes().includes("invisible");
}

it("starts with one line and keeps the room of its steps, which come after a few seconds", async () => {
    const view = shallowMount(AgentStarts, { props: { starts: startsOf(start("Ada")) } });

    expect(view.text()).toContain("Getting ready");
    expect(view.findComponent(StartSteps).exists()).toBe(true);
    expect(areDetailsHidden(view)).toBe(true);

    await vi.advanceTimersByTimeAsync(4000);
    expect(areDetailsHidden(view)).toBe(false);
    view.unmount();
});

it("shows the steps at once after a reload halfway, and says aloud what happens", () => {
    const view = shallowMount(AgentStarts, { props: { starts: startsOf(start("Ada", { secondsRunning: 90 })) } });

    expect(areDetailsHidden(view)).toBe(false);
    expect(view.get("[role=status]").text()).toContain("Making its container");
    view.unmount();
});

it("says what an agent waits for and marks it, alone and in a group", () => {
    const wait = {
        reason: "provider_busy" as const,
        next: "tries_again" as const,
        line: "Sol 6.2 is busy · Trying again",
    };
    const waiting = start("Ada", { secondsRunning: 90, wait });

    const alone = mount(AgentStarts, { props: { starts: startsOf(waiting) } });
    const group = mount(AgentStarts, { props: { starts: startsOf(waiting, start("Grace")) } });

    expect(alone.get("[data-waits-for=provider_busy]").text()).toBe(wait.line);
    expect(group.findAll("[data-waits-for]")).toHaveLength(1);
    alone.unmount();
    group.unmount();
});

it("updates the minutes of a running step", async () => {
    const step = {
        key: "container",
        label: "Making its container",
        status: "running" as const,
        secondsRunning: 0,
        duration: null,
    };
    const view = mount(StartSteps, { props: { steps: [step] } });

    await vi.advanceTimersByTimeAsync(60_000);

    expect(view.text()).toContain("1 min");
    view.unmount();
});

it("shows each agent of a group, and why the one that failed did", () => {
    const failure = { reason: "No room", output: null, actions: [], holding: [] };
    const starts = startsOf(start("Ada"), start("Grace", { status: "failed", failure }));
    const view = shallowMount(AgentStarts, { props: { starts } });

    expect(areDetailsHidden(view)).toBe(false);
    expect(view.findComponent(StartList).props("starts")).toHaveLength(2);
    expect(view.findAllComponents(StartFailure)).toHaveLength(1);
    expect(view.findComponent(StartFailure).props("withReason")).toBe(false);
    view.unmount();
});
