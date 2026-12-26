// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import { defineComponent, h, nextTick, shallowRef } from "vue";
import type { PanelItemData } from "@generated/types/core";

type StepShown = { agentId: string; step: string; line: string };

let show: (shown: StepShown) => void;

vi.mock("@shared/useViewerEvent", () => ({
    useViewerEvent: (_event: string, listener: (shown: StepShown) => void) => (show = listener),
}));

const { useStartedAgentSteps } = await import("./useStartedAgentSteps");

function itemOf(key: string, iconStatus: PanelItemData["iconStatus"], line: string): PanelItemData {
    return { key, iconStatus, line } as PanelItemData;
}

function linesOf(items: () => PanelItemData[]): () => string {
    const shown = mount(
        defineComponent({
            setup() {
                const listed = useStartedAgentSteps(items);

                return () => h("p", listed.value.map(({ line }) => line).join(", "));
            },
        }),
    );

    return () => shown.text();
}

it("puts the words of the newest step in place, and leaves out one that comes late", async () => {
    const lines = linesOf(() => [itemOf("ada", "working", "Thinking"), itemOf("bob", "working", "Thinking")]);

    show({ agentId: "ada", step: "02", line: "Runs a command" });
    show({ agentId: "ada", step: "01", line: "Reads files" });
    await nextTick();

    expect(lines()).toBe("Runs a command, Thinking");
});

it("keeps the words of an agent that waits, and those of a list that was read again", async () => {
    const items = shallowRef([itemOf("ada", "waiting", "Waiting"), itemOf("bob", "working", "Thinking")]);
    const lines = linesOf(() => items.value);

    show({ agentId: "ada", step: "01", line: "Reads files" });
    show({ agentId: "bob", step: "02", line: "Reads files" });
    await nextTick();

    expect(lines()).toBe("Waiting, Reads files");

    items.value = [itemOf("ada", "waiting", "Waiting"), itemOf("bob", "working", "Changes files")];
    await nextTick();

    expect(lines()).toBe("Waiting, Changes files");
});
