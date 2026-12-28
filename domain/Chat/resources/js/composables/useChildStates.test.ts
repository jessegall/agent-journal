// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import { defineComponent, h, nextTick, shallowRef } from "vue";
import type { StartedAgentStateData } from "@generated/types/chat";

let show: (shown: { state: StartedAgentStateData }) => void;

vi.mock("@shared/useViewerEvent", () => ({
    useViewerEvent: (_event: string, listener: typeof show) => (show = listener),
}));

const { useChildStates } = await import("./useChildStates");

function stateOf(agentId: string, label: string): StartedAgentStateData {
    return { agentId, label } as StartedAgentStateData;
}

it("puts a state that comes in in its place, adds a new child, and lets go of both once the page reads again", async () => {
    const read = shallowRef([stateOf("ada", "Works"), stateOf("bob", "Works")]);
    const page = mount(
        defineComponent({
            setup() {
                const states = useChildStates(() => read.value);

                return () => h("p", states.value.map(({ agentId, label }) => `${agentId} ${label}`).join(", "));
            },
        }),
    );

    show({ state: stateOf("ada", "Finished") });
    show({ state: stateOf("cleo", "Starts") });
    await nextTick();

    expect(page.text()).toBe("ada Finished, bob Works, cleo Starts");

    read.value = [stateOf("ada", "Works")];
    await nextTick();

    expect(page.text()).toBe("ada Works");
});
