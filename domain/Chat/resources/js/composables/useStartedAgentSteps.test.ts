// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import { defineComponent, h, nextTick, shallowRef } from "vue";
import type { PanelItemData } from "@generated/types/core";
import { LONGEST_SHOWING_MS, ROLL_MS, STILL_AFTER_MS } from "./useActivityQueue";

type StepShown = { agentId: string; step: string; line: string; isThinking: boolean };

let show: (shown: StepShown) => void;

vi.mock("@shared/useViewerEvent", () => ({
    useViewerEvent: (_event: string, listener: (shown: StepShown) => void) => (show = listener),
}));

const { useStartedAgentSteps } = await import("./useStartedAgentSteps");

beforeEach(() => void vi.useFakeTimers());
afterEach(() => void vi.useRealTimers());

function itemOf(key: string, iconStatus: PanelItemData["iconStatus"], line: string): PanelItemData {
    return { key, iconStatus, line } as PanelItemData;
}

function run(agentId: string, step: string, line: string): void {
    show({ agentId, step, line, isThinking: false });
}

function think(agentId: string, step: string): void {
    show({ agentId, step, line: "Thinking", isThinking: true });
}

async function pass(milliseconds: number): Promise<void> {
    vi.advanceTimersByTime(milliseconds);

    await nextTick();
}

function linesOf(items: () => PanelItemData[]) {
    const shown = mount(
        defineComponent({
            setup() {
                const listed = useStartedAgentSteps(items);

                return () => h("p", listed.value.map(({ line }) => line).join(", "));
            },
        }),
    );

    return { lines: () => shown.text(), leave: () => shown.unmount() };
}

it("puts the words of the newest step in place, and leaves out one that comes late", async () => {
    const { lines } = linesOf(() => [itemOf("ada", "working", "Thinking"), itemOf("bob", "working", "Thinking")]);

    run("ada", "02", "Runs a command");
    run("ada", "01", "Reads files");
    await pass(0);

    expect(lines()).toBe("Runs a command, Thinking");
});

it("lets a quick command linger, and says that the agent thinks only after a silence", async () => {
    const { lines } = linesOf(() => [itemOf("ada", "working", "Thinking")]);

    run("ada", "01", "Runs a command");
    await pass(100);
    think("ada", "02");
    await pass(ROLL_MS + LONGEST_SHOWING_MS + STILL_AFTER_MS - 101);

    expect(lines()).toBe("Runs a command");

    await pass(1);

    expect(lines()).toBe("Thinking");
});

it("shows each of several commands in a row for a while", async () => {
    const { lines } = linesOf(() => [itemOf("ada", "working", "Thinking")]);
    const seen: string[] = [];

    ["Reads files", "Runs a command", "Changes files"].forEach((line, index) => run("ada", `0${index}`, line));
    think("ada", "04");

    for (let shown = 0; shown < 3; shown++) {
        await pass(1);
        seen.push(lines());
        await pass(ROLL_MS + LONGEST_SHOWING_MS - 1);
    }

    expect(seen).toEqual(["Reads files", "Runs a command", "Changes files"]);
});

it("says at once that an agent waits or is done, whatever still waits to be shown", async () => {
    const items = shallowRef([itemOf("ada", "working", "Thinking"), itemOf("bob", "working", "Thinking")]);
    const { lines } = linesOf(() => items.value);

    run("ada", "01", "Runs a command");
    run("ada", "02", "Reads files");
    run("bob", "03", "Reads files");
    items.value = [itemOf("ada", "done", "Done"), itemOf("bob", "waiting", "Waits for you")];
    await pass(0);

    expect(lines()).toBe("Done, Waits for you");
    expect(vi.getTimerCount()).toBe(0);
});

it("holds to a list that was read again once the last command had its time", async () => {
    const items = shallowRef([itemOf("bob", "working", "Thinking")]);
    const { lines } = linesOf(() => items.value);

    run("bob", "02", "Reads files");
    items.value = [itemOf("bob", "working", "Changes files")];
    await pass(0);

    expect(lines()).toBe("Reads files");

    await pass(ROLL_MS + LONGEST_SHOWING_MS + STILL_AFTER_MS);

    expect(lines()).toBe("Changes files");
});

it("leaves no timer behind when its list goes, and starts none while nobody looks", async () => {
    const { lines, leave } = linesOf(() => [itemOf("ada", "working", "Thinking")]);

    run("ada", "01", "Runs a command");
    leave();
    expect(vi.getTimerCount()).toBe(0);

    const hidden = vi.spyOn(document, "hidden", "get").mockReturnValue(true);
    const unseen = linesOf(() => [itemOf("ada", "working", "Thinking")]);

    run("ada", "02", "Reads files");
    await pass(0);

    expect(unseen.lines()).toBe("Reads files");
    expect(vi.getTimerCount()).toBe(0);
    expect(lines()).toBeDefined();

    hidden.mockRestore();
});
