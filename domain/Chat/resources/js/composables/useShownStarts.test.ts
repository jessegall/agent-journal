// @vitest-environment happy-dom
import { effectScope, nextTick, ref, shallowRef, type EffectScope } from "vue";
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import type { ChatShowPage } from "@generated/types/chat";
import { useShownStarts } from "./useShownStarts";

type AgentStarts = NonNullable<ChatShowPage["agentStarts"]>;

const HEIGHT = 480;

let scope: EffectScope;

beforeEach(() => {
    vi.useFakeTimers();
    scope = effectScope();
});

afterEach(() => {
    scope.stop();
    vi.useRealTimers();
});

function startsOf(id: string, secondsRunning: number, status = "running"): AgentStarts {
    return { title: "", description: null, starts: [{ id, secondsRunning, status }] } as unknown as AgentStarts;
}

function chatWith(given: AgentStarts | null) {
    const list = document.createElement("div");
    const entries = document.createElement("div");

    list.append(entries);
    Object.defineProperty(list, "offsetHeight", { value: HEIGHT });

    const starts = shallowRef(given);
    const isAnswering = ref(false);
    const chatKey = ref("chat");

    const read = scope.run(() =>
        useShownStarts(
            () => starts.value,
            () => isAnswering.value,
            () => chatKey.value,
            shallowRef(entries),
            shallowRef(null),
        ),
    )!;

    return { ...read, starts, isAnswering, chatKey };
}

it("says nothing about a start that is over within a second", async () => {
    const chat = chatWith(startsOf("a", 0));

    await vi.advanceTimersByTimeAsync(900);
    expect(chat.shown.value).toBeNull();

    chat.starts.value = null;
    await vi.advanceTimersByTimeAsync(5000);
    expect(chat.shown.value).toBeNull();
    expect(chat.keptHeight.value).toBe(0);
});

it("shows a start from a second on, and at once when it runs longer already or has failed", async () => {
    const chat = chatWith(startsOf("a", 0));

    await vi.advanceTimersByTimeAsync(1000);

    expect(chat.shown.value).not.toBeNull();
    expect(chatWith(startsOf("b", 30)).shown.value).not.toBeNull();
    expect(chatWith(startsOf("c", 0, "failed")).shown.value).not.toBeNull();
});

it("gives its place to the answer with the height the chat had, and does not come back for it", async () => {
    const chat = chatWith(startsOf("a", 30));

    chat.isAnswering.value = true;
    await nextTick();
    expect(chat.shown.value).toBeNull();
    expect(chat.keptHeight.value).toBe(HEIGHT);

    chat.isAnswering.value = false;
    await nextTick();
    expect(chat.shown.value).toBeNull();

    chat.starts.value = startsOf("b", 30);
    await nextTick();
    expect(chat.shown.value).not.toBeNull();

    chat.chatKey.value = "other";
    await nextTick();
    expect(chat.keptHeight.value).toBe(0);
});
